program LegacyCSV;

{$mode objfpc}{$H+}

uses
  SysUtils, DateUtils, Process;

procedure ExecCmd(const cmd: string);
var
  outStr: string;
  ok: Boolean;
begin
  outStr := '';
  ok := RunCommand('/bin/sh', ['-c', cmd], outStr);
  if (not ok) then
    WriteLn('Command failed: ', cmd, ' :: ', outStr);
end;

type
  TTelemetryRow = record
    RecordedAt     : TDateTime;
    RecordedUnix   : Int64;
    LogicalBlock   : string;
    SampleNo       : Integer;
    Voltage        : Double;
    Temp           : Double;
    SourceFile     : string;
    Comment        : string;
  end;

function GetEnvDef(const name, def: string): string;
var v: string;
begin
  v := GetEnvironmentVariable(name);
  if v = '' then Exit(def) else Exit(v);
end;

function RandFloat(minV, maxV: Double): Double;
begin
  Result := minV + Random * (maxV - minV);
end;

function EscapeXml(const s: string): string;
begin
  Result := StringReplace(s, '&', '&amp;', [rfReplaceAll]);
  Result := StringReplace(Result, '<', '&lt;', [rfReplaceAll]);
  Result := StringReplace(Result, '>', '&gt;', [rfReplaceAll]);
  Result := StringReplace(Result, '"', '&quot;', [rfReplaceAll]);
  Result := StringReplace(Result, '''', '&apos;', [rfReplaceAll]);
end;

procedure WriteText(const path, content: string);
var
  f: TextFile;
begin
  AssignFile(f, path);
  Rewrite(f);
  Write(f, content);
  CloseFile(f);
end;

procedure GenerateXlsx(const dest: string; const row: TTelemetryRow);
var
  tmpDir, sheetDir, relDir: string;
  contentTypes, relsRoot, wbRels, workbook, sheet: string;
begin
  tmpDir   := IncludeTrailingPathDelimiter(GetTempDir) + 'xlsx_' + IntToStr(Random(1000000));
  sheetDir := tmpDir + '/xl/worksheets';
  relDir   := tmpDir + '/xl/_rels';
  ForceDirectories(sheetDir);
  ForceDirectories(relDir);
  ForceDirectories(tmpDir + '/_rels');

  contentTypes :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' +
    '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' +
    '<Default Extension="xml" ContentType="application/xml"/>' +
    '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' +
    '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' +
    '</Types>';

  relsRoot :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
    '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' +
    '</Relationships>';

  wbRels :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
    '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' +
    '</Relationships>';

  workbook :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ' +
    'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
    '<sheets><sheet name="telemetry" sheetId="1" r:id="rId1"/></sheets></workbook>';

  sheet :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
    '<sheetData>' +
    '<row r="1">' +
      '<c t="str"><v>recorded_at</v></c>' +
      '<c t="str"><v>recorded_at_unix</v></c>' +
      '<c t="str"><v>logical_block</v></c>' +
      '<c t="str"><v>sample_no</v></c>' +
      '<c t="str"><v>voltage</v></c>' +
      '<c t="str"><v>temp</v></c>' +
      '<c t="str"><v>source_file</v></c>' +
      '<c t="str"><v>comment</v></c>' +
    '</row>' +
    '<row r="2">' +
      '<c t="str"><v>' + EscapeXml(FormatDateTime('yyyy-mm-dd"T"hh:nn:ss.zzz"Z"', row.RecordedAt)) + '</v></c>' +
      '<c t="n"><v>' + IntToStr(row.RecordedUnix) + '</v></c>' +
      '<c t="str"><v>' + EscapeXml(row.LogicalBlock) + '</v></c>' +
      '<c t="n"><v>' + IntToStr(row.SampleNo) + '</v></c>' +
      '<c t="n"><v>' + FloatToStr(row.Voltage) + '</v></c>' +
      '<c t="n"><v>' + FloatToStr(row.Temp) + '</v></c>' +
      '<c t="str"><v>' + EscapeXml(row.SourceFile) + '</v></c>' +
      '<c t="str"><v>' + EscapeXml(row.Comment) + '</v></c>' +
    '</row>' +
    '</sheetData>' +
    '</worksheet>';

  WriteText(tmpDir + '/[Content_Types].xml', contentTypes);
  WriteText(tmpDir + '/_rels/.rels', relsRoot);
  WriteText(relDir + '/workbook.xml.rels', wbRels);
  WriteText(tmpDir + '/xl/workbook.xml', workbook);
  WriteText(sheetDir + '/sheet1.xml', sheet);

  // pack to xlsx
  ExecCmd('cd "' + tmpDir + '" && zip -qr "' + dest + '" .');
end;

function BuildRow(const fileName: string): TTelemetryRow;
var
  nowUtc: TDateTime;
  logic: string;
begin
  nowUtc := LocalTimeToUniversal(Now);
  if Random < 0.85 then logic := 'ИСТИНА' else logic := 'ЛОЖЬ';
  Result.RecordedAt   := nowUtc;
  Result.RecordedUnix := DateTimeToUnix(nowUtc);
  Result.LogicalBlock := logic;
  Result.SampleNo     := 1000 + Random(9000);
  Result.Voltage      := RandFloat(3.2, 12.6);
  Result.Temp         := RandFloat(-50.0, 80.0);
  Result.SourceFile   := fileName;
  Result.Comment      := 'авто-сгенерировано ' + FormatDateTime('yyyy-mm-dd', nowUtc);
end;

procedure GenerateAndCopy();
var
  outDir, fn, fullpath, xlsxPath, pghost, pgport, pguser, pgpass, pgdb, copyCmd: string;
  f: TextFile;
  ts: string;
  row: TTelemetryRow;
begin
  outDir := GetEnvDef('CSV_OUT_DIR', '/data/csv');
  ts := FormatDateTime('yyyymmdd_hhnnss', Now);
  fn := 'telemetry_' + ts + '.csv';
  fullpath := IncludeTrailingPathDelimiter(outDir) + fn;
  xlsxPath := IncludeTrailingPathDelimiter(outDir) + ChangeFileExt(fn, '.xlsx');
  ForceDirectories(outDir);

  // generate structured row
  row := BuildRow(fn);

  // write CSV
  AssignFile(f, fullpath);
  Rewrite(f);
  Writeln(f, 'recorded_at,recorded_at_unix,logical_block,sample_no,voltage,temp,source_file,comment');
  Writeln(f,
    FormatDateTime('yyyy-mm-dd"T"hh:nn:ss.zzz"Z"', row.RecordedAt) + ',' +
    IntToStr(row.RecordedUnix) + ',' +
    row.LogicalBlock + ',' +
    IntToStr(row.SampleNo) + ',' +
    FormatFloat('0.00', row.Voltage) + ',' +
    FormatFloat('0.00', row.Temp) + ',' +
    row.SourceFile + ',' +
    row.Comment
  );
  CloseFile(f);

  // render XLSX twin
  GenerateXlsx(xlsxPath, row);

  // COPY into Postgres
  pghost := GetEnvDef('PGHOST', 'db');
  pgport := GetEnvDef('PGPORT', '5432');
  pguser := GetEnvDef('PGUSER', 'monouser');
  pgpass := GetEnvDef('PGPASSWORD', 'monopass');
  pgdb   := GetEnvDef('PGDATABASE', 'monolith');

  // Use psql with COPY FROM PROGRAM for simplicity
  // Here we call psql reading from file
  copyCmd := 'PGPASSWORD=' + pgpass + ' psql "host=' + pghost + ' port=' + pgport + ' user=' + pguser + ' dbname=' + pgdb + '" ' +
             '-c "\copy telemetry_legacy(recorded_at, recorded_at_unix, logical_block, sample_no, voltage, temp, source_file, comment) ' +
             'FROM ''' + fullpath + ''' WITH (FORMAT csv, HEADER true, DELIMITER '','')"';
  // Execute
  ExecCmd(copyCmd);
end;

var period: Integer;
begin
  Randomize;
  period := StrToIntDef(GetEnvDef('GEN_PERIOD_SEC', '300'), 300);
  while True do
  begin
    try
      GenerateAndCopy();
    except
      on E: Exception do
        WriteLn('Legacy error: ', E.Message);
    end;
    Sleep(period * 1000);
  end;
end.
