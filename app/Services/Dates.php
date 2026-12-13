<?php
namespace App\Services;
use Morilog\Jalali\CalendarUtils;
class Dates {public static function parse($value):?string {if($value===null||trim((string)$value)==='')return null; $v=strtr(trim((string)$value),array_combine(preg_split('//u','۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩',-1,PREG_SPLIT_NO_EMPTY),str_split('01234567890123456789'))); if(!preg_match('~^(\d{4})[./-](\d{1,2})[./-](\d{1,2})$~',$v,$m))return null; [$y,$mo,$d]=array_map('intval',array_slice($m,1)); if($y<1700){if(!CalendarUtils::isValidateJalaliDate($y,$mo,$d))return null;[$y,$mo,$d]=CalendarUtils::toGregorian($y,$mo,$d);} return checkdate($mo,$d,$y)?sprintf('%04d-%02d-%02d',$y,$mo,$d):null;} public static function show($v):string {return $v?\Morilog\Jalali\Jalalian::fromDateTime($v)->format('Y/m/d'):'';} }
