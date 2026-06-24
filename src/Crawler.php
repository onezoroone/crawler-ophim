<?php

namespace Ophim\Crawler\OphimCrawler;

use Ophim\Core\Models\Movie;
use Illuminate\Support\Str;
use Ophim\Core\Models\Actor;
use Ophim\Core\Models\Category;
use Ophim\Core\Models\Director;
use Ophim\Core\Models\Episode;
use Ophim\Core\Models\Region;
use Ophim\Core\Models\Tag;
use Ophim\Crawler\OphimCrawler\Contracts\BaseCrawler;
use Illuminate\Support\Facades\DB;

class Crawler extends BaseCrawler
{
    protected function normalizeString($string)
    {
        $string = mb_strtolower($string, 'UTF-8');
        $string = preg_replace('/[^a-z0-9]/', '', $string);
        return $string;
    }

    public function handle()
    {
        $payload = json_decode($body = file_get_contents($this->link), true);

        $this->checkIsInExcludedList($payload);

        $movie = Movie::where('update_handler', static::class)
            ->where('slug', $payload['movie']['slug'])
            ->first();

        if(!$movie){
            $year = $payload['movie']['year'] ?? null;
            $originalName = $payload['movie']['origin_name'] ?? null;
            $normalizedSearch = $this->normalizeString($originalName . $year);

            $movie = $this->checkMovie($originalName, $year, $normalizedSearch);
        }

        if (!$this->hasChange($movie, md5($body)) && $this->forceUpdate == false) {
            return false;
        }

        // $info = (new Collector($payload, $this->fields, $this->forceUpdate))->get();
        $collector = new Collector($payload, $this->fields, $this->forceUpdate);
        $collector->isExistingRecord = $movie !== null;
        $info = $collector->get();

        if ($movie) {
            $movie->updated_at = now();
            $movie->update(collect($info)->only($this->fields)->merge(['update_checksum' => md5($body)])->toArray());
        } else {
            $movie = Movie::create(array_merge($info, [
                'update_handler' => static::class,
                'update_identity' => $payload['movie']['_id'],
                'update_checksum' => md5($body)
            ]));
        }

        $this->syncActors($movie, $payload);
        $this->syncDirectors($movie, $payload);
        $this->syncCategories($movie, $payload);
        $this->syncRegions($movie, $payload);
        $this->syncTags($movie, $payload);
        $this->syncStudios($movie, $payload);
        $this->updateEpisodes($movie, $payload);
    }

    public function handleNguonc()
    {
        $payload = json_decode($body = file_get_contents($this->link), true);
        $this->checkIsInExcludedListNguonc($payload);

        $movie = Movie::where('update_handler', static::class)
            ->where('slug', $payload['movie']['slug'])
            ->first();

        if(!$movie){
            $info = $payload['movie'] ?? [];
            $year = $info['category']['3']['list'][0]['name'] ?? '';
            $originalName = $info['original_name'] ?? '';
            $normalizedSearch = $this->normalizeString($originalName . $year);

            $movie = $this->checkMovie($originalName, $year, $normalizedSearch);
        }

        if (!$this->hasChange($movie, md5($body)) && $this->forceUpdate == false) {
            return false;
        }


        // $info = (new Collector($payload, $this->fields, $this->forceUpdate))->getNguonc();
        $collector = new Collector($payload, $this->fields, $this->forceUpdate);
        $collector->isExistingRecord = $movie !== null;
        $info = $collector->getNguonc();

        if ($movie) {
            $movie->updated_at = now();
            $movie->update(collect($info)->only($this->fields)->merge(['update_checksum' => md5($body)])->toArray());
        } else {
            $movie = Movie::create(array_merge($info, [
                'update_handler' => static::class,
                'update_identity' => $payload['movie']['id'],
                'update_checksum' => md5($body)
            ]));
        }

        $this->syncActorsNguonc($movie, $payload);
        $this->syncDirectorsNguonc($movie, $payload);
        $this->syncCategoriesNguonc($movie, $payload);
        $this->syncRegionsNguonc($movie, $payload);
        $this->syncTags($movie, $payload);
        $this->syncStudios($movie, $payload);
        $this->updateEpisodesNguonc($movie, $payload);
    }

    public function handleKKPhim()
    {
        $payload = json_decode($body = file_get_contents($this->link), true);

        $this->checkIsInExcludedList($payload);

        $movie = Movie::where('update_handler', static::class)
            ->where('slug', $payload['movie']['slug'])
            ->first();

        if(!$movie){
            $year = $payload['movie']['year'] ?? '';
            $originalName = $payload['movie']['origin_name'] ?? '';
            $normalizedSearch = $this->normalizeString($originalName . $year);

            $movie = $this->checkMovie($originalName, $year, $normalizedSearch);
        }

        if (!$this->hasChange($movie, md5($body)) && $this->forceUpdate == false) {
            return false;
        }

        // $info = (new Collector($payload, $this->fields, $this->forceUpdate))->getKKPhim();
        $collector = new Collector($payload, $this->fields, $this->forceUpdate);
        $collector->isExistingRecord = $movie !== null;
        $info = $collector->getKKPhim();

        if ($movie) {
            $movie->updated_at = now();
            $movie->update(collect($info)->only($this->fields)->merge(['update_checksum' => md5($body)])->toArray());
        } else {
            $movie = Movie::create(array_merge($info, [
                'update_handler' => static::class,
                'update_identity' => $payload['movie']['_id'],
                'update_checksum' => md5($body)
            ]));
        }

        $this->syncActors($movie, $payload);
        $this->syncDirectors($movie, $payload);
        $this->syncCategories($movie, $payload);
        $this->syncRegions($movie, $payload);
        $this->syncTags($movie, $payload);
        $this->syncStudios($movie, $payload);
        $this->updateEpisodesKKPhim($movie, $payload);
    }

    protected function hasChange(?Movie $movie, $checksum)
    {
        return is_null($movie) || ($movie->update_checksum != $checksum);
    }

    protected function checkIsInExcludedList($payload)
    {
        $newType = $payload['movie']['type'];
        if (in_array($newType, $this->excludedType)) {
            throw new \Exception("Thuộc định dạng đã loại trừ");
        }

        $newCategories = collect($payload['movie']['category'])->pluck('name')->toArray();
        if (array_intersect($newCategories, $this->excludedCategories)) {
            throw new \Exception("Thuộc thể loại đã loại trừ");
        }

        $newRegions = collect($payload['movie']['country'])->pluck('name')->toArray();
        if (array_intersect($newRegions, $this->excludedRegions)) {
            throw new \Exception("Thuộc quốc gia đã loại trừ");
        }
    }

    protected function checkIsInExcludedListNguonc($payload)
    {
        $newCategories = collect($payload['movie']['category']['2']['list'])->pluck('name');
        $type = collect($payload['movie']['category']['1']['list'])->pluck('name');
        if($newCategories->contains('Hoạt Hình')){
            $newType = 'hoathinh';
        }else if($type->contains('TV shows')){
            $newType = 'tvshows';
        }else if($type->contains('Phim lẻ')){
            $newType = 'single';
        }else if($type->contains('Phim bộ')){
            $newType = 'series';
        }else{
            $newType = 'series';
        }

        if (in_array($newType, $this->excludedType)) {
            throw new \Exception("Thuộc định dạng đã loại trừ");
        }
        $newCategories = $newCategories->toArray();
        if (array_intersect($newCategories, $this->excludedCategories)) {
            throw new \Exception("Thuộc thể loại đã loại trừ");
        }
        $newRegions = isset($payload['movie']['category']['4']['list'])
            ? collect($payload['movie']['category']['4']['list'])->pluck('name')->toArray()
            : ['Quốc Gia Khác'];
        if (array_intersect($newRegions, $this->excludedRegions)) {
            throw new \Exception("Thuộc quốc gia đã loại trừ");
        }
    }

    protected function syncActors($movie, array $payload)
    {
        if (!in_array('actors', $this->fields)) return;

        $actors = [];
        foreach ($payload['movie']['actor'] as $actor) {
            if (!trim($actor)) continue;
            $actors[] = Actor::firstOrCreate(['name' => trim($actor)])->id;
        }
        $movie->actors()->sync($actors);
    }

    protected function syncDirectors($movie, array $payload)
    {
        if (!in_array('directors', $this->fields)) return;

        $directors = [];
        foreach ($payload['movie']['director'] as $director) {
            if (!trim($director)) continue;
            $directors[] = Director::firstOrCreate(['name' => trim($director)])->id;
        }
        $movie->directors()->sync($directors);
    }

    protected function syncCategories($movie, array $payload)
    {
        if (!in_array('categories', $this->fields)) return;
        $categories = [];
        foreach ($payload['movie']['category'] as $category) {
            if (!trim($category['name'])) continue;
            $categories[] = Category::firstOrCreate(['name' => trim($category['name'])])->id;
        }
        if($payload['movie']['type'] === 'hoathinh') $categories[] = Category::firstOrCreate(['name' => 'Hoạt Hình'])->id;
        if($payload['movie']['type'] === 'tvshows') $categories[] = Category::firstOrCreate(['name' => 'TV Shows'])->id;
        $movie->categories()->sync($categories);
    }

    protected function syncRegions($movie, array $payload)
    {
        if (!in_array('regions', $this->fields)) return;

        $regions = [];
        foreach ($payload['movie']['country'] as $region) {
            if (!trim($region['name'])) continue;
            $regions[] = Region::firstOrCreate(['name' => trim($region['name'])])->id;
        }
        $movie->regions()->sync($regions);
    }

    protected function syncTags($movie, array $payload)
    {
        if (!in_array('tags', $this->fields)) return;

        $tags = [];
        $tags[] = Tag::firstOrCreate(['name' => trim($movie->name)])->id;
        $tags[] = Tag::firstOrCreate(['name' => trim($movie->origin_name)])->id;

        $movie->tags()->sync($tags);
    }

    protected function syncStudios($movie, array $payload)
    {
        if (!in_array('studios', $this->fields)) return;
    }

    protected function updateEpisodes($movie, $payload)
    {
        if (!in_array('episodes', $this->fields)) return;
        $flag = 0;
        $index_vietsub = 1;
        $index_thuyetminh = 1;
        foreach ($payload['episodes'] as $server) {
            if(str_contains($server['server_name'], 'Vietsub')){
                $server['server_name'] = 'Vietsub #' . $index_vietsub;
                $index_vietsub++;
            }else{
                $server['server_name'] = 'Thuyết minh #' . $index_thuyetminh;
                $index_thuyetminh++;
            }
            foreach ($server['server_data'] as $episode) {
                if ($episode['link_m3u8']) {
                    Episode::updateOrCreate([
                        'name' => $episode['name'],
                        'movie_id' => $movie->id,
                        'server' => $server['server_name'],
                        'type' => 'm3u8',
                        'source' => 'ophim'
                    ], [
                        'link' => $episode['link_m3u8'],
                        'slug' => 'tap-' . Str::slug($episode['name'])
                    ]);
                    $flag++;
                }
                if ($episode['link_embed']) {
                    Episode::updateOrCreate([
                        'name' => $episode['name'],
                        'movie_id' => $movie->id,
                        'server' => $server['server_name'],
                        'type' => 'embed',
                        'source' => 'ophim'
                    ], [
                        'link' => $episode['link_embed'],
                        'slug' => 'tap-' . Str::slug($episode['name'])
                    ]);
                    $flag++;
                }
            }
        }
    }

    protected function syncActorsNguonc($movie, array $payload)
    {
        if (!in_array('actors', $this->fields)) return;

        $actors = [];
        $casts = explode(',', $payload['movie']['casts']);
        foreach ($casts as $actor) {
            if (!trim($actor)) continue;
            $actors[] = Actor::firstOrCreate(['name' => trim($actor)])->id;
        }
        $movie->actors()->sync($actors);
    }

    protected function syncDirectorsNguonc($movie, array $payload)
    {
        if (!in_array('directors', $this->fields)) return;

        $directors = [];
        $list = explode(',', $payload['movie']['director']);
        foreach ($list as $director) {
            if (!trim($director)) continue;
            $directors[] = Director::firstOrCreate(['name' => trim($director)])->id;
        }
        $movie->directors()->sync($directors);
    }

    protected function syncCategoriesNguonc($movie, array $payload)
    {
        if (!in_array('categories', $this->fields)) return;
        $categories = [];
        $list = $payload['movie']['category']['2']['list'] ?? [];
        foreach ($list as $category) {
            if (!trim($category['name'])) continue;
            $categories[] = Category::firstOrCreate(['name' => trim($category['name'])])->id;
        }
        $movie->categories()->sync($categories);
    }

    protected function syncRegionsNguonc($movie, array $payload)
    {
        if (!in_array('regions', $this->fields)) return;

        $regions = [];
        $list = $payload['movie']['category']['4']['list'] ?? ['Quốc Gia Khác'];
        foreach ($list as $region) {
            if (!trim($region['name'])) continue;
            $regions[] = Region::firstOrCreate(['name' => trim($region['name'])])->id;
        }
        $movie->regions()->sync($regions);
    }

    protected function updateEpisodesNguonc($movie, $payload)
    {
        if (!in_array('episodes', $this->fields)) return;
        $flag = 0;
        $index_vietsub = 1;
        $index_thuyetminh = 1;
        foreach ($payload['movie']['episodes'] as $server) {
            if(str_contains($server['server_name'], 'Vietsub')){
                $server['server_name'] = 'Vietsub #' . $index_vietsub;
                $index_vietsub++;
            }else{
                $server['server_name'] = 'Thuyết minh #' . $index_thuyetminh;
                $index_thuyetminh++;
            }

            foreach ($server['items'] as $episode) {
                if (ctype_alpha($episode['name'])) {
                    $episode['name'] = ucfirst(strtolower($episode['name']));
                }
                if ($episode['embed']) {
                    Episode::updateOrCreate([
                        'name' => $episode['name'],
                        'movie_id' => $movie->id,
                        'server' => $server['server_name'],
                        'source' => 'nguonc',
                        'type' => 'embed',
                    ], [
                        'link' => $episode['embed'],
                        'slug' => 'tap-' . Str::slug($episode['name'])
                    ]);
                    $flag++;
                }
            }
        }
    }

    protected function updateEpisodesKKPhim($movie, $payload)
    {
        if (!in_array('episodes', $this->fields)) return;
        $index_vietsub = 1;
        $index_thuyetminh = 1;
        foreach ($payload['episodes'] as $server) {
            if(str_contains($server['server_name'], 'Vietsub')){
                $server['server_name'] = 'Vietsub #' . $index_vietsub;
                $index_vietsub++;
            }else{
                $server['server_name'] = 'Thuyết minh #' . $index_thuyetminh;
                $index_thuyetminh++;
            }
            foreach ($server['server_data'] as $episode) {
                if (str_contains($episode['name'], 'Tập')) {
                    $episode['name'] = str_replace('Tập', '', $episode['name']);
                    $episode['name'] = trim($episode['name']);
                }

                if (is_numeric($episode['name']) && intval($episode['name']) < 10) {
                    $episode['name'] = ltrim($episode['name'], '0');
                } elseif (ctype_alpha($episode['name'])) {
                    $episode['name'] = ucfirst(strtolower($episode['name']));
                }
                if ($episode['link_m3u8']) {
                    Episode::updateOrCreate([
                        'name' => $episode['name'],
                        'movie_id' => $movie->id,
                        'server' => $server['server_name'],
                        'type' => 'm3u8',
                        'source' => 'kkphim'
                    ], [
                        'link' => $episode['link_m3u8'],
                        'slug' => 'tap-' . Str::slug($episode['name'])
                    ]);
                }
                if ($episode['link_embed']) {
                    Episode::updateOrCreate([
                        'name' => $episode['name'],
                        'movie_id' => $movie->id,
                        'server' => $server['server_name'],
                        'type' => 'embed',
                        'source' => 'kkphim'
                    ], [
                        'link' => $episode['link_embed'],
                        'slug' => 'tap-' . Str::slug($episode['name'])
                    ]);
                }
            }
        }
    }

    protected function checkMovie($originalName, $year, $normalizedSearch)
    {
        return Movie::where(function ($query) use ($originalName, $year, $normalizedSearch) {
            $query->where(function ($subQuery) use ($originalName, $year) {
                $subQuery->where('origin_name', $originalName)
                         ->where('publish_year', $year);
            })->orWhereRaw(
                "? = LOWER(
                    REGEXP_REPLACE(
                        CONCAT(IFNULL(origin_name, ''), IFNULL(publish_year, '')),
                        '[^a-z0-9]',
                        ''
                    )
                )",
                [$normalizedSearch]
            );
        })->first();
    }
}
