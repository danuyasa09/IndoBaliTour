<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Car
 * 
 * @property string|null $title
 * @property string|null $img
 * @property string|null $content
 * @property string|null $status
 * @property string|null $slug
 *
 * @package App\Models
 */
class Car extends Model
{
    use \App\Models\Concerns\SeparatesFinancePrograms;

	protected $table = 'car';
	public $timestamps = false;

	protected $fillable = [
		'title',
		'img',
		'content',
		'status',
		'slug'
	];

	public function financialTransactions()
	{
		return $this->hasMany(FinancialTransaction::class, 'car_id');
	}
}
