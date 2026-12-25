<?php
defined('ABSPATH') || exit;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as Reader;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;

function aarogya_excel_library() {
    $path=dirname(__DIR__).'/vendor/autoload.php';
    if (!is_file($path)) throw new InvalidArgumentException('Excel support requires Composer install in aarogya-core.');
    require_once $path;
}
function aarogya_export_rows(): Generator {
    global $wpdb;
    yield array_keys(AAROGYA_FIELDS);
    $last=0;
    do {
        $rows=$wpdb->get_results($wpdb->prepare('SELECT m.*,i.* FROM '.aarogya_private_source().' WHERE m.id>%d ORDER BY m.id LIMIT 250',$last),ARRAY_A);
        foreach($rows as $row) {
            $last=$row['id'];
            $row['price']=aarogya_money($row['price_minor']);
            $row['mrp']=aarogya_money($row['mrp_minor']);
            yield array_map(fn($k)=>(string)($row[$k]??''),array_keys(AAROGYA_FIELDS));
        }
    } while(count($rows)===250);
}
function aarogya_xlsx(iterable $rows,$path) {
    aarogya_excel_library();
    $book=new Spreadsheet();
    $sheet=$book->getActiveSheet();
    $sheet->setTitle('Inventory')->freezePane('A2');
    foreach(range('A','M') as $col) $sheet->getColumnDimension($col)->setWidth(in_array($col,['B','C','G'])?32:18);
    foreach($rows as $n=>$values) foreach($values as $k=>$v)
        $sheet->setCellValueExplicit([$k+1,$n+1],$v,DataType::TYPE_STRING);
    $sheet->getStyle('A1:M1')->getFont()->setBold(true);
    (new Writer($book))->save($path);
    $book->disconnectWorksheets();
}
function aarogya_export($type) {
    if ($type==='xlsx') aarogya_excel_library();
    nocache_headers();
    header('Content-Disposition: attachment; filename="aarogya-inventory.'.$type.'"');
    header('Content-Type: '.($type==='csv'?'text/csv; charset=utf-8':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'));
    if ($type==='csv') {
        $out=fopen('php://output','wb');
        fwrite($out,"\xEF\xBB\xBF");
        foreach(aarogya_export_rows() as $row) fputcsv($out,array_map(fn($v)=>preg_match('/^\s*[+=@-]/u',$v)?"'".$v:$v,$row),',','"','');
        fclose($out);
    } else aarogya_xlsx(aarogya_export_rows(),'php://output');
    exit;
}
function aarogya_file_rows($path,$type): Generator {
    if ($type==='csv') {
        $in=fopen($path,'rb');
        if (fread($in,3)!=="\xEF\xBB\xBF") rewind($in);
        try {
            while(($row=fgetcsv($in,0,',','"',''))!==false) yield $row;
        } finally {fclose($in);}
        return;
    }
    aarogya_excel_library();
    $zip=new ZipArchive();
    if ($zip->open($path)!==true) throw new InvalidArgumentException('Invalid Excel file.');
    $bytes=0;
    for ($i=0;$i<$zip->numFiles;$i++) $bytes+=$zip->statIndex($i)['size'];
    $zip->close();
    if ($bytes>16000000) throw new InvalidArgumentException('Workbook is too large.');
    $reader=new Reader();
    $info=$reader->listWorksheetInfo($path);
    if (count($info)!==1 || $info[0]['totalRows']>1001 || $info[0]['totalColumns']>count(AAROGYA_FIELDS))
        throw new InvalidArgumentException('Use one sheet with the exported columns and up to 1,000 entries.');
    $book=$reader->load($path);
    $sheet=$book->getSheet(0);
    for ($n=1;$n<=$sheet->getHighestDataRow();$n++) {
        $row=[];
        foreach(range('A','M') as $col) {
            $cell=$sheet->getCell($col.$n);
            if ($cell->isFormula()) throw new InvalidArgumentException("Replace formulas with values in row $n.");
            $value=$cell->getValue();
            if ($col==='I' && is_numeric($value) && Date::isDateTime($cell)) $value=Date::excelToDateTimeObject($value)->format('Y-m-d');
            $row[]=$value;
        }
        yield $row;
    }
    $book->disconnectWorksheets();
}
function aarogya_parse_rows(iterable $rows): array {
    $fields=array_keys(AAROGYA_FIELDS);
    $result=[];
    foreach($rows as $index=>$values) {
        if (!$index) {
            if ($values!==$fields) throw new InvalidArgumentException('Use the exported column names and order.');
            continue;
        }
        if (!array_filter($values,fn($v)=>$v!==null && $v!=='')) continue;
        if (count($result)>=1000 || count($values)!==count($fields)) throw new InvalidArgumentException('Check column count and row limit.');
        try {
            $result[]=aarogya_validate_stock(array_combine($fields,$values));
        } catch(InvalidArgumentException $e) {
            throw new InvalidArgumentException('Row '.($index+1).' — '.$e->getMessage());
        }
    }
    if (!$result) throw new InvalidArgumentException('The file contains no entries.');
    return $result;
}
function aarogya_import(): array {
    $file=$_FILES['upload']??[];
    $type=strtolower(pathinfo($file['name']??'',PATHINFO_EXTENSION));
    if (!in_array($type,['csv','xlsx'],true) || !empty($file['error']) || !is_uploaded_file($file['tmp_name']) || $file['size']>2097152)
        throw new InvalidArgumentException('Upload a CSV or XLSX file up to 2 MB.');
    return aarogya_parse_rows(aarogya_file_rows($file['tmp_name'],$type));
}
