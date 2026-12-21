<?php
namespace App\Service;

use InvalidArgumentException;

/**
 * Resolver dan validator format turnamen serta sistem eliminasi (SRP & OCP).
 */
class TurnamenFormatResolver {
    public const FORMAT_LIGA_ONLY = 'LIGA_ONLY';
    public const FORMAT_KNOCKOUT_ONLY = 'KNOCKOUT_ONLY';
    public const FORMAT_LIGA_KNOCKOUT = 'LIGA_KNOCKOUT';

    public const ELIM_SINGLE = 'SINGLE';
    public const ELIM_DOUBLE = 'DOUBLE';

    public const VALID_FORMATS = [
        self::FORMAT_LIGA_ONLY,
        self::FORMAT_KNOCKOUT_ONLY,
        self::FORMAT_LIGA_KNOCKOUT,
    ];

    public const VALID_ELIMINASI = [
        self::ELIM_SINGLE,
        self::ELIM_DOUBLE,
    ];

    public const VALID_GAME_CODES = ['FF', 'PUBGM', 'MLBB', 'VAL', 'EFB'];

    /**
     * Normalisasi payload turnamen dan tentukan fase default sesuai format & sistem eliminasi.
     *
     * @return array{payload: array, fases: array, format_turnamen: string, sistem_eliminasi: ?string, seed_klasemen: bool}
     */
    public function resolve(array $data): array {
        $this->validateGameCodeIfPresent($data);

        $format = $this->resolveFormat($data);
        $eliminasi = $this->resolveEliminasi($data);

        $normalized = $data;
        $topPlayoff = (int) ($data['top_lolos_playoff'] ?? $data['top_playoff'] ?? 4);

        if ($format === self::FORMAT_LIGA_ONLY) {
            $boLiga = (int) ($data['bo_liga'] ?? 0);
            if ($boLiga < 1) {
                throw new InvalidArgumentException('Format LIGA_ONLY mewajibkan bo_liga minimal 1');
            }
            $normalized['bo_liga'] = $boLiga;
            $normalized['bo_playoff'] = 0;
            $normalized['top_lolos_playoff'] = 0;

            return [
                'payload'          => $normalized,
                'fases'            => [
                    [
                        'nama_fase' => 'Regular Season (Klasemen)',
                        'tipe_fase' => 'LIGA',
                        'urutan'    => 1,
                        'status'    => 'BELUM_MULAI',
                    ],
                ],
                'format_turnamen'  => $format,
                'sistem_eliminasi' => null,
                'seed_klasemen'    => true,
            ];
        }

        if ($format === self::FORMAT_KNOCKOUT_ONLY) {
            $boPlayoff = (int) ($data['bo_playoff'] ?? 0);
            if ($boPlayoff < 1) {
                throw new InvalidArgumentException('Format KNOCKOUT_ONLY mewajibkan bo_playoff minimal 1');
            }
            $normalized['bo_liga'] = 0;
            $normalized['bo_playoff'] = $boPlayoff;
            $normalized['top_lolos_playoff'] = 0;
            $normalized['poin_menang'] = 0;
            $normalized['poin_seri'] = 0;
            $normalized['poin_kalah'] = 0;

            return [
                'payload'          => $normalized,
                'fases'            => [
                    [
                        'nama_fase' => $this->knockoutPhaseName($eliminasi),
                        'tipe_fase' => 'KNOCKOUT',
                        'urutan'    => 1,
                        'status'    => 'BELUM_MULAI',
                    ],
                ],
                'format_turnamen'  => $format,
                'sistem_eliminasi' => $eliminasi,
                'seed_klasemen'    => false,
            ];
        }

        // LIGA_KNOCKOUT
        $boLiga = (int) ($data['bo_liga'] ?? 0);
        $boPlayoff = (int) ($data['bo_playoff'] ?? 0);
        if ($boLiga < 1 || $boPlayoff < 1) {
            throw new InvalidArgumentException('Format LIGA_KNOCKOUT mewajibkan bo_liga dan bo_playoff minimal 1');
        }
        if ($topPlayoff < 2) {
            throw new InvalidArgumentException('Format LIGA_KNOCKOUT mewajibkan top_lolos_playoff minimal 2');
        }

        $normalized['bo_liga'] = $boLiga;
        $normalized['bo_playoff'] = $boPlayoff;
        $normalized['top_lolos_playoff'] = $topPlayoff;

        return [
            'payload'          => $normalized,
            'fases'            => [
                [
                    'nama_fase' => 'Regular Season (Liga)',
                    'tipe_fase' => 'LIGA',
                    'urutan'    => 1,
                    'status'    => 'BELUM_MULAI',
                ],
                [
                    'nama_fase' => $this->knockoutPhaseName($eliminasi),
                    'tipe_fase' => 'KNOCKOUT',
                    'urutan'    => 2,
                    'status'    => 'BELUM_MULAI',
                ],
            ],
            'format_turnamen'  => $format,
            'sistem_eliminasi' => $eliminasi,
            'seed_klasemen'    => true,
        ];
    }

    /**
     * Turunkan metadata format_turnamen dan sistem_eliminasi dari baris database.
     */
    public function deriveMetadata(array $row): array {
        $boLiga = (int) ($row['bo_liga'] ?? 0);
        $boPlayoff = (int) ($row['bo_playoff'] ?? 0);

        if ($boLiga > 0 && $boPlayoff <= 0) {
            $format = self::FORMAT_LIGA_ONLY;
            $eliminasi = null;
        } elseif ($boLiga <= 0 && $boPlayoff > 0) {
            $format = self::FORMAT_KNOCKOUT_ONLY;
            $eliminasi = $this->inferEliminasiFromPhaseName($row['knockout_nama_fase'] ?? null);
        } else {
            $format = self::FORMAT_LIGA_KNOCKOUT;
            $eliminasi = $this->inferEliminasiFromPhaseName($row['knockout_nama_fase'] ?? null);
        }

        unset($row['knockout_nama_fase']);
        $row['format_turnamen'] = $format;
        $row['sistem_eliminasi'] = $eliminasi;
        return $row;
    }

    private function validateGameCodeIfPresent(array $data): void {
        $rawCode = $data['game'] ?? $data['kode_game'] ?? $data['singkatan_game'] ?? null;
        if ($rawCode === null || trim((string) $rawCode) === '') {
            return;
        }
        $code = strtoupper(trim((string) $rawCode));
        if (!in_array($code, self::VALID_GAME_CODES, true)) {
            throw new InvalidArgumentException('Kode game tidak valid. Pilihan yang didukung: ' . implode(', ', self::VALID_GAME_CODES));
        }
    }

    private function resolveFormat(array $data): string {
        $raw = strtoupper(trim((string) ($data['format_turnamen'] ?? '')));
        if ($raw !== '') {
            if (!in_array($raw, self::VALID_FORMATS, true)) {
                throw new InvalidArgumentException('Format turnamen harus LIGA_ONLY, KNOCKOUT_ONLY, atau LIGA_KNOCKOUT');
            }
            return $raw;
        }

        $boLiga = (int) ($data['bo_liga'] ?? 3);
        $boPlayoff = (int) ($data['bo_playoff'] ?? 5);
        if ($boLiga <= 0 && $boPlayoff <= 0) {
            throw new InvalidArgumentException('bo_liga dan bo_playoff tidak boleh keduanya bernilai 0');
        }
        if ($boLiga > 0 && $boPlayoff <= 0) {
            return self::FORMAT_LIGA_ONLY;
        }
        if ($boLiga <= 0 && $boPlayoff > 0) {
            return self::FORMAT_KNOCKOUT_ONLY;
        }
        return self::FORMAT_LIGA_KNOCKOUT;
    }

    private function resolveEliminasi(array $data): string {
        $raw = strtoupper(trim((string) ($data['sistem_eliminasi'] ?? self::ELIM_DOUBLE)));
        if ($raw === '') {
            return self::ELIM_DOUBLE;
        }
        if (!in_array($raw, self::VALID_ELIMINASI, true)) {
            throw new InvalidArgumentException('Sistem eliminasi harus SINGLE atau DOUBLE');
        }
        return $raw;
    }

    private function knockoutPhaseName(string $eliminasi): string {
        return $eliminasi === self::ELIM_SINGLE
            ? 'Knockout (Single Elimination)'
            : 'Playoffs (Upper & Lower Bracket)';
    }

    private function inferEliminasiFromPhaseName(?string $phaseName): string {
        if ($phaseName !== null && stripos($phaseName, 'Single Elimination') !== false) {
            return self::ELIM_SINGLE;
        }
        return self::ELIM_DOUBLE;
    }
}
