<?php
/** Pengganti SheetsRepository di memori untuk pengujian (tidak menyentuh Google Sheets). */
use App\Repositories\SheetsRepository;
class FakeSheets extends SheetsRepository {
  public array $data = []; public array $schema;
  public function __construct() { $this->schema = require dirname(__DIR__) . '/app/Config/schema.php'; foreach ($this->schema as $n=>$h) $this->data[$n]=[]; }
  public function ensureSheet(string $n): bool { if(isset($this->data[$n])) return false; $this->data[$n]=[]; return true; }
  public function ensureHeaders(string $n, array $h): bool { $this->schema[$n]=$h; return true; }
  public function getSheetRows(string $n): array { $o=[]; foreach($this->data[$n] as $i=>$r){ $r['_row']=$i+2; $o[]=$r; } return $o; }
  public function findRowById(string $n, string $c, string $id): ?array { foreach($this->getSheetRows($n) as $r) if(($r[$c]??null)===$id) return $r; return null; }
  public function appendSheetRow(string $n, array $d): void { $h=$this->schema[$n]; $row=[]; foreach($h as $c){ $v=$d[$c]??''; $row[$c]=is_bool($v)?($v?'TRUE':'FALSE'):(string)$v; } foreach(array_keys($d) as $k) if(!in_array($k,$h,true)) throw new RuntimeException("kolom $k"); $this->data[$n][]=$row; }
  public function updateSheetRow(string $n, int $r, array $d): void { foreach($d as $k=>$v){ if(!in_array($k,$this->schema[$n],true)) throw new RuntimeException("kolom $k"); $this->data[$n][$r-2][$k]=(string)$v; } }
  public int $calls=0; public ?string $failAfter=null;
  public function appendSheetRows(string $n, array $rows): void { foreach($rows as $r) $this->appendSheetRow($n,$r); }
  public function updateSheetRows(string $n, array $u): void { foreach($u as $row=>$d) $this->updateSheetRow($n,(int)$row,$d); }
  public function getSpreadsheetInfo(): array { return ['title' => 'Uji', 'sheets' => array_keys($this->data)]; }
  public function getSheetData(string $n): array { $h = $this->schema[$n] ?? []; $o = [$h]; foreach (($this->data[$n] ?? []) as $r) { $line = []; foreach ($h as $c) { $line[] = $r[$c] ?? ''; } $o[] = $line; } return $o; }
}
