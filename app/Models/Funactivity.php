<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Funactivity extends Model
{
    use \App\Models\Concerns\SeparatesFinancePrograms;

	protected $table = 'funactivity';
	public $timestamps = false;

	protected $casts = [
		'hit' => 'int'
	];

	protected $fillable = [
		'title',
		'content',
		'hit',
		'status',
		'pricelist',
		'price',
		'description',
		'slug',
		'img'
	];

	/**
	 * Relasi ke transaksi keuangan kas
	 */
	public function financialTransactions()
	{
		return $this->hasMany(FinancialTransaction::class, 'activity_id');
	}

	/**
	 * Accessor untuk URL gambar
	 */
	public function getImageUrlAttribute()
	{
		if (!$this->img) {
			return null;
		}
		if (str_starts_with($this->img, 'http')) {
			return $this->img;
		}
		return asset('images/fun_activities/' . $this->img);
	}
}
