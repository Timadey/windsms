<?php

namespace App\Services;

use App\Support\NigerianPhone;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use OpenSpout\Reader\CSV;
use OpenSpout\Reader\XLSX;
use ZipArchive;

/**
 * Finds names and phone numbers in whatever people have: a pasted list, a
 * spreadsheet or their phone book.
 */
class ContactReader
{
    public const MAX_ROWS = 20_000;

    private const MAX_COLUMNS = 50;

    private const MAX_UNPACKED_BYTES = 100_000_000;

    private const PHONE_HEADINGS = ['phone', 'mobile', 'tel', 'gsm', 'whatsapp', 'number', 'contact'];

    /** @var array<string, string> phone => name */
    private array $people = [];

    /** @var array<int, array{raw: string, name: string, problem: string}> */
    private array $problems = [];

    private int $repeats = 0;

    /**
     * @return array{people: array<string, string>, problems: array, repeats: int}
     */
    public function fromText(string $text): array
    {
        foreach (preg_split('/\R/u', $text) as $line) {
            preg_match_all('/\+?\(?\d[\d\s().-]*\d/', $line, $found);
            $numbers = array_values(array_filter($found[0], fn ($n) => strlen(preg_replace('/\D/', '', $n)) >= 5));

            if ($numbers === []) {
                continue; // A heading, a name on its own or a blank line.
            }

            $name = count($numbers) === 1 ? $this->cleanName(str_replace($numbers[0], ' ', $line)) : '';

            foreach ($numbers as $number) {
                $read = NigerianPhone::extract($number);
                $this->repeats += $read['repeats'];
                $alone = count($read['numbers']) + count($read['invalid']) === 1;

                foreach ([...$read['numbers'], ...$read['invalid']] as $one) {
                    $this->add($one, $alone ? $name : '');
                }
            }
        }

        return $this->result();
    }

    /**
     * @param  array<int, array{name?: string|null, tel?: string[]}>  $contacts
     */
    public function fromPhoneBook(array $contacts): array
    {
        foreach ($contacts as $contact) {
            // One contact often lists the same number twice, written differently.
            $numbers = collect($contact['tel'] ?? [])->unique(fn ($tel) => NigerianPhone::normalise($tel) ?? $tel);
            $numbers->each(fn ($tel) => $this->add($tel, $contact['name'] ?? ''));
        }

        return $this->result();
    }

    /**
     * @throws \Exception with a message for the user
     */
    public function fromFile(UploadedFile $file): array
    {
        $rows = $this->rows($file);
        $phoneColumn = $this->phoneColumn($rows);

        if ($phoneColumn === null) {
            throw new \Exception('We could not find a column of phone numbers in that file.');
        }

        $heading = NigerianPhone::normalise($rows[0][$phoneColumn] ?? '') === null && ! preg_match('/\d{5}/', $rows[0][$phoneColumn] ?? '')
            ? array_map(fn ($cell) => Str::lower($cell), $rows[0])
            : null;
        $nameColumns = $this->nameColumns($heading, $rows, $phoneColumn);

        foreach (array_slice($rows, $heading ? 1 : 0) as $row) {
            $raw = $row[$phoneColumn] ?? '';

            if ($raw !== '') {
                $this->add($raw, implode(' ', array_filter(array_map(fn ($i) => $row[$i] ?? '', $nameColumns))));
            }
        }

        return $this->result();
    }

    private function add(string $raw, string $name): void
    {
        $phone = NigerianPhone::normalise($raw);
        $name = $this->cleanName($name);

        if ($phone === null) {
            $this->problems[] = ['raw' => mb_strimwidth(trim($raw), 0, 40, '…'), 'name' => $name, 'problem' => NigerianPhone::problem($raw)];
        } elseif (isset($this->people[$phone])) {
            $this->repeats++;
            $this->people[$phone] = $this->people[$phone] ?: $name;
        } else {
            $this->people[$phone] = $name;
        }
    }

    private function result(): array
    {
        return ['people' => $this->people, 'problems' => $this->problems, 'repeats' => $this->repeats];
    }

    private function cleanName(string $name): string
    {
        $name = preg_replace('/^\s*\d+[.)]\s+/', '', mb_substr($name, 0, 200)); // "12. Ada"
        $name = trim(preg_replace('/\s+/u', ' ', $name), " \t,;:|-–—\"'()[]<>*•");

        return mb_substr($name, 0, 100);
    }

    /** @return array<int, string[]> */
    private function rows(UploadedFile $file): array
    {
        $excel = strtolower($file->getClientOriginalExtension()) === 'xlsx';
        $path = $file->getRealPath();
        $rows = [];

        try {
            if ($excel) {
                $this->refuseHuge($path);
                $reader = new XLSX\Reader;
            } else {
                $options = new CSV\Options;
                $options->FIELD_DELIMITER = $this->delimiter($path);
                $options->ENCODING = mb_check_encoding((string) file_get_contents($path), 'UTF-8') ? 'UTF-8' : 'Windows-1252';
                $reader = new CSV\Reader($options);
            }

            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map($this->cell(...), array_slice(array_values($row->toArray()), 0, self::MAX_COLUMNS));

                    if (count($rows) > self::MAX_ROWS + 1) {
                        break;
                    }
                }
                break; // Only the first sheet.
            }

            $reader->close();
        } catch (\Throwable $e) {
            report($e);

            throw new \Exception('We could not open that file. Save it again as CSV or Excel (.xlsx) and try once more.');
        }

        if ($rows === []) {
            throw new \Exception('That file is empty.');
        }

        if (count($rows) > self::MAX_ROWS + 1) {
            throw new \Exception('That file has more than '.number_format(self::MAX_ROWS).' rows. Split it and upload each part.');
        }

        return $rows;
    }

    /** An .xlsx is a zip: a few MB can unpack to many GB. */
    private function refuseHuge(string $path): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new \RuntimeException('Not a spreadsheet.');
        }

        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size += $zip->statIndex($i)['size'] ?? 0;
        }
        $zip->close();

        if ($size > self::MAX_UNPACKED_BYTES) {
            throw new \RuntimeException('Spreadsheet unpacks to too much.');
        }
    }

    private function cell(mixed $value): string
    {
        return match (true) {
            // Excel keeps 08031234567 as the number 8031234567.
            is_float($value) => sprintf('%.0f', $value),
            is_int($value), is_string($value) => trim(mb_substr((string) $value, 0, 200)),
            $value instanceof DateTimeInterface, is_bool($value) => '',
            default => '',
        };
    }

    private function delimiter(string $path): string
    {
        $line = (string) fgets(fopen($path, 'r'));

        return collect([',', ';', "\t", '|'])->sortByDesc(fn ($d) => substr_count($line, $d))->first();
    }

    /** The column with the most phone numbers, or else the one headed "phone". */
    private function phoneColumn(array $rows): ?int
    {
        $scores = [];

        foreach (array_slice($rows, 0, 200) as $row) {
            foreach ($row as $i => $cell) {
                $scores[$i] = ($scores[$i] ?? 0) + (NigerianPhone::normalise($cell) !== null ? 1 : 0);
            }
        }

        if ($scores && max($scores) > 0) {
            return array_search(max($scores), $scores, true);
        }

        foreach ($rows[0] as $i => $cell) {
            if (Str::contains(Str::lower($cell), self::PHONE_HEADINGS)) {
                return $i;
            }
        }

        return null;
    }

    /** @return int[] */
    private function nameColumns(?array $heading, array $rows, int $phoneColumn): array
    {
        if ($heading) {
            foreach ([['full name'], ['name', 'names', 'customer', 'customer name', 'display name'], ['first name', 'firstname', 'last name', 'lastname', 'surname']] as $wanted) {
                $columns = array_keys(array_intersect($heading, $wanted));

                if ($columns) {
                    return $columns;
                }
            }
        }

        // The first other column that holds words.
        foreach ($rows[$heading ? 1 : 0] ?? [] as $i => $cell) {
            if ($i !== $phoneColumn && preg_match('/^\p{L}[\p{L}\s.\'-]+$/u', $cell)) {
                return [$i];
            }
        }

        return [];
    }
}
