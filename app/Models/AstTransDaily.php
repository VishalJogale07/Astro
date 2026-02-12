<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AstTransDaily extends Model {
    protected $table = 'asttransdaily';
    protected $primaryKey = 'AstTransDailyID';
    public $timestamps = false;
    protected $fillable = ['DayID', 'SignID', 'AstEng', 'AstHin'];

    public function options() {
        return $this->hasMany(AstTransOptionsDaily::class, 'AstTransDailyID', 'AstTransDailyID');
    }
}