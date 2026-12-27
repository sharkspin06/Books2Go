<?php
namespace App;
use Illuminate\Support\Facades\DB;
use PDO;

class AdminDatabase {
    // Preserve associative fetches and the existing reporting SQL on both drivers.
    public static function connection():PDO{
        $pdo=DB::connection()->getPdo();
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
        if(DB::getDriverName()==='sqlite'){
            $pdo->sqliteCreateFunction('CURDATE',fn()=>today()->toDateString(),0);
            $pdo->sqliteCreateFunction('DATEDIFF',fn($a,$b)=>(strtotime($a)-strtotime($b))/86400,2);
            $pdo->sqliteCreateFunction('CONCAT',fn(...$values)=>implode('',$values));
        }
        return $pdo;
    }

    public static function separator():string{
        return DB::getDriverName()==='sqlite'?',':' SEPARATOR ';
    }
}
