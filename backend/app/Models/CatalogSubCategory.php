<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogSubCategory extends Model
{
    protected $fillable = ['upstream_id', 'category_id', 'name', 'slug', 'image_url'];
}
