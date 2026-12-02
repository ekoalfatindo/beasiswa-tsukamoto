<?php

declare(strict_types=1);

namespace App\Services\ScholarshipDss;

use App\Models\ScholarshipApplication;
use App\Models\ScholarshipApplicationValue;

/**
 * Resolver input fuzzy untuk sebuah aplikasi pendaftaran.
 *
 * Mengubah nilai kriteria (dari aplikasi / data mahasiswa) menjadi nilai
 * numerik per kode variabel fuzzy, termasuk pemetaan kategori -> numerik.
 */
final class InputResolver
{
    /**
     * @param  array<int, array<string, mixed>>  $variables  dari engine config / snapshot
     * @param  array<int, array<string, mixed>>  $criteria
     * @return array{inputs: array<string, float>, detail: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    public function resolve(ScholarshipApplication $application, array $variables, array $criteria): array
    {
        $application->loadMissing(['values.criterion', 'mahasiswa']);

        $criteriaById = collect($criteria)->keyBy('id');
        $valuesByCriteria = $application->values->keyBy('criteria_id');
        $mahasiswa = $application->mahasiswa;

        $inputs = [];
        $detail = [];
        $errors = [];

        foreach ($variables as $variable) {
            if (($variable['role'] ?? 'input') !== 'input' || ($variable['is_active'] ?? true) === false) {
                continue;
            }

            $criteriaId = $variable['criteria_id'] ?? null;
            $criterion = $criteriaById->get($criteriaId);

            $resolution = $this->resolveVariableValue(
                $variable,
                $criterion,
                $valuesByCriteria->get($criteriaId),
                $mahasiswa,
            );

            $detail[] = $resolution['detail'];

            if ($resolution['value'] === null) {
                $errors[] = "Variabel '{$variable['code']}' tidak memiliki nilai input yang valid"
                    .($criterion ? " (kriteria {$criterion['code']})." : '.');

                continue;
            }

            $value = $this->normalize($resolution['value'], $variable['normalization'] ?? null);
            $inputs[$variable['code']] = $value;
        }

        return ['inputs' => $inputs, 'detail' => $detail, 'errors' => $errors];
    }

    /**
     * @return array{value: float|null, detail: array<string, mixed>}
     */
    private function resolveVariableValue(
        array $variable,
        ?array $criterion,
        ?ScholarshipApplicationValue $value,
        $mahasiswa,
    ): array {
        $base = [
            'variable_code' => $variable['code'],
            'variable_name' => $variable['name'] ?? $variable['code'],
            'criteria_code' => $criterion['code'] ?? null,
            'raw_value' => null,
            'resolved_value' => null,
            'source' => null,
        ];

        if ($criterion === null) {
            // Variabel tanpa kriteria: ambil langsung dari mahasiswa bila nama
            // variabel cocok dengan kolom mahasiswa (mis. ipk, penghasilan_ortu).
            $attr = $variable['code'];
            if ($mahasiswa !== null && isset($mahasiswa->{$attr})) {
                $base['raw_value'] = $mahasiswa->{$attr};
                $base['resolved_value'] = (float) $mahasiswa->{$attr};
                $base['source'] = 'mahasiswa';

                return ['value' => (float) $mahasiswa->{$attr}, 'detail' => $base];
            }

            return ['value' => null, 'detail' => $base];
        }

        $source = $criterion['source'] ?? 'application';
        $base['source'] = $source;

        if ($source === 'mahasiswa') {
            $attr = $criterion['code'];
            if ($mahasiswa !== null && isset($mahasiswa->{$attr})) {
                $base['raw_value'] = $mahasiswa->{$attr};
                $base['resolved_value'] = (float) $mahasiswa->{$attr};

                return ['value' => (float) $mahasiswa->{$attr}, 'detail' => $base];
            }

            // Fallback ke nilai aplikasi bila ada.
            $source = 'application';
        }

        if ($source !== 'application' || $value === null) {
            return ['value' => null, 'detail' => $base];
        }

        // Kriteria numerik.
        if (($criterion['data_type'] ?? 'decimal') !== 'category') {
            if ($value->value_numeric !== null) {
                $base['raw_value'] = $value->value_numeric;
                $base['resolved_value'] = (float) $value->value_numeric;

                return ['value' => (float) $value->value_numeric, 'detail' => $base];
            }

            if ($value->value_text !== null && is_numeric($value->value_text)) {
                $base['raw_value'] = $value->value_text;
                $base['resolved_value'] = (float) $value->value_text;

                return ['value' => (float) $value->value_text, 'detail' => $base];
            }

            return ['value' => null, 'detail' => $base];
        }

        // Kriteria kategori: petakan value_category -> numerik via category_options.
        $category = $value->value_category ?? $value->value_text;
        $base['raw_value'] = $category;

        foreach ($criterion['category_options'] ?? [] as $option) {
            $optionValue = $option['value'] ?? null;
            if ($optionValue === null || (string) $optionValue !== (string) $category) {
                continue;
            }

            $numeric = $option['fuzzy_value']
                ?? $option['numeric']
                ?? $option['score']
                ?? (is_numeric($option['value'] ?? null) ? $option['value'] : null);

            if ($numeric !== null && is_numeric($numeric)) {
                $base['resolved_value'] = (float) $numeric;
                $base['mapping'] = $option['label'] ?? $optionValue;

                return ['value' => (float) $numeric, 'detail' => $base];
            }
        }

        return ['value' => null, 'detail' => $base];
    }

    /**
     * Normalisasi nilai input (mis. rupiah -> juta).
     */
    private function normalize(float $value, ?string $strategy): float
    {
        return match ($strategy) {
            'millions' => $value / 1_000_000,
            'thousands' => $value / 1_000,
            'percent' => $value / 100,
            default => $value,
        };
    }

    /**
     * Validasi kelengkapan input wajib untuk sebuah aplikasi.
     *
     * @param  array<int, array<string, mixed>>  $criteria
     * @return array<int, string>
     */
    public function requiredInputErrors(ScholarshipApplication $application, array $criteria): array
    {
        $application->loadMissing('values');
        // Baris nilai dianggap terisi hanya bila minimal satu kolom bernilai
        // non-null/non-kosong — baris kosong tidak boleh lolos validasi wajib.
        $filled = $application->values
            ->filter(fn (ScholarshipApplicationValue $v) => $v->value_numeric !== null
                || filled($v->value_text)
                || filled($v->value_category))
            ->pluck('criteria_id')->all();

        $errors = [];
        foreach ($criteria as $criterion) {
            // Kriteria bersumber dari data mahasiswa tidak diisi lewat form aplikasi.
            if (($criterion['source'] ?? 'application') !== 'application') {
                continue;
            }
            if (($criterion['is_required'] ?? false) && ($criterion['is_active'] ?? true)
                && ! in_array($criterion['id'], $filled, true)) {
                $errors[] = "Kriteria wajib '{$criterion['code']}' belum diisi.";
            }
        }

        return $errors;
    }
}
