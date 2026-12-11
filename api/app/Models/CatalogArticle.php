<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogArticle extends Model
{
    protected $table = 'catalog_articles';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['Catalog_id', 'Title', 'Author', 'Subject', 'Pages', 'PublishYear', 'Abstract', 'CreateDate'];

    protected $casts = ['CreateDate' => 'datetime'];
}
