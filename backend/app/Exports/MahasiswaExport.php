<?php

declare(strict_types=1);

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MahasiswaExport
{
    public function __construct(private readonly Builder $query) {}

    public function download(string $filename): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues([
                'NAMA MAHASISWA',
                'NAMA PERGURUAN TINGGI',
                'NIM',
                'IPK',
                'ALAMAT',
                'TELEPON',
                'PENGHASILAN ORANG TUA',
            ]));

            foreach ($this->query->orderBy('nama')->cursor() as $mahasiswa) {
                $writer->addRow(Row::fromValues([
                    $mahasiswa->nama,
                    $mahasiswa->nama_pt,
                    $mahasiswa->nim,
                    (float) $mahasiswa->ipk,
                    $mahasiswa->alamat,
                    $mahasiswa->telp,
                    (int) $mahasiswa->penghasilan_ortu,
                ]));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
