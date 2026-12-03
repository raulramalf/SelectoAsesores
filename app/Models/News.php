<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    protected $fillable = [
        'title', 'content', 'summary', 'category', 
        'image', 'source', 'source_url', 'slug', 'status'
    ];

    /**
     * Noticias visibles en la web pública: aprobadas y del día.
     * La página /noticias, el menú y el sitemap usan esta misma regla.
     */
    public function scopeVisiblesHoy($query)
    {
        return $query->where('status', 'published')
            ->whereDate('created_at', \Carbon\Carbon::today());
    }

    protected function image(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn ($value) => $value ?? $this->getFallbackImage(),
        );
    }

    private function getFallbackImage()
    {
        // Imagen propia y ligera (sin depender de servidores de terceros).
        return '/images/noticia-default.svg';
    }
}
