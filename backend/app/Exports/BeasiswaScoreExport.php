<?php

declare(strict_types=1);

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BeasiswaScoreExport
{
    public function __construct(private readonly Builder $query) {}

    public function download(string $filename): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues([
                'PERINGKAT',
                'NAMA MAHASISWA',
                'NAMA PERGURUAN TINGGI',
                'NIM',
                'IPK',
                'ALAMAT',
                'TELEPON',
                'PENGHASILAN ORANG TUA',
                'SKOR',
                'WAKTU HITUNG',
            ]));

            $rank = 1;

            foreach ($this->query->with('mahasiswa')->orderByDesc('score')->orderBy('mahasiswa_id')->cursor() as $score) {
                $mahasiswa = $score->mahasiswa;

                $writer->addRow(Row::fromValues([
                    $rank++,
                    $mahasiswa->nama,
                    $mahasiswa->nama_pt,
                    $mahasiswa->nim,
                    (float) $mahasiswa->ipk,
                    $mahasiswa->alamat,
                    $mahasiswa->telp,
                    (int) $mahasiswa->penghasilan_ortu,
                    (float) $score->score,
                    $score->calculated_at?->format('d/m/Y H:i') ?? '-',
                ]));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
