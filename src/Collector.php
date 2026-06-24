<?php

namespace Ophim\Crawler\OphimCrawler;

use Illuminate\Support\Facades\Log;
use Intervention\Image\ImageManagerStatic as Image;
use Illuminate\Support\Facades\Storage;

class Collector
{
    protected $fields;
    protected $payload;
    protected $forceUpdate;
    public $isExistingRecord = false;

    public function __construct(array $payload, array $fields, $forceUpdate)
    {
        $this->fields = $fields;
        $this->payload = $payload;
        $this->forceUpdate = $forceUpdate;
    }

    public function get(): array
    {
        $info = $this->payload['movie'] ?? [];
        $episodes = $this->payload['episodes'] ?? [];

        $data = [
            'name' => $info['name'],
            'origin_name' => $info['origin_name'],
            'publish_year' => $info['year'],
            'content' => $info['content'],
            'type' =>  $this->getMovieType($info, $episodes),
            'status' => $info['status'],
            // 'thumb_url' => $this->getThumbImage($info['slug'], $info['thumb_url']),
            // 'poster_url' => $this->getPosterImage($info['slug'], $info['poster_url']),
            'is_copyright' => $info['is_copyright'],
            'trailer_url' => $info['trailer_url'] ?? "",
            'quality' => $info['quality'],
            'language' => $info['lang'],
            'episode_time' => $info['time'],
            'episode_current' => $info['episode_current'],
            'episode_total' => $info['episode_total'],
            'notify' => $info['notify'],
            'showtimes' => $info['showtimes'],
            'is_shown_in_theater' => $info['chieurap'],
        ];

        if (!$this->isExistingRecord) {
            $data['thumb_url'] = $this->getThumbImage($info['slug'], $info['thumb_url']);
            $data['poster_url'] = $this->getPosterImage($info['slug'], $info['poster_url']);
        }

        return $data;
    }

    public function getNguonc(): array
    {
        $info = $this->payload['movie'] ?? [];
        $episodes = $this->payload['episodes'] ?? [];
        $year = $info['category']['3']['list'][0]['name'] ?? null;
        $type = collect($info['category']['1']['list'])->pluck('name');
        $status = $type->contains('Phim đang chiếu') ? 'ongoing'
                    : (count(reset($episodes)[0]['items'] ?? []) == $info['total_episodes'] ? 'completed' : 'ongoing');
        $data = [
            'name' => $info['name'],
            'origin_name' => $info['original_name'] ?? $info['name'],
            'publish_year' => $year,
            'content' => $info['description'],
            'type' =>  $this->getMovieTypeNguonc($info, $episodes),
            'status' => $status,
            // 'thumb_url' => $this->getThumbImage($info['slug'], $info['thumb_url']),
            // 'poster_url' => $this->getPosterImage($info['slug'], $info['poster_url']),
            'quality' => $info['quality'],
            'language' => $info['language'],
            'episode_time' => $info['time'],
            'episode_current' => $info['current_episode'],
            'episode_total' => $info['total_episodes'],
            'notify' => "",
            'showtimes' => "",
        ];

        if (!$this->isExistingRecord) {
            $data['thumb_url'] = $this->getThumbImage($info['slug'], $info['thumb_url']);
            $data['poster_url'] = $this->getPosterImage($info['slug'], $info['poster_url']);
        }

        return $data;
    }

    public function getKKPhim(): array
    {
        $info = $this->payload['movie'] ?? [];
        $episodes = $this->payload['episodes'] ?? [];

        $data = [
            'name' => $info['name'],
            'origin_name' => $info['origin_name'],
            'publish_year' => $info['year'],
            'content' => $info['content'],
            'type' =>  $this->getMovieType($info, $episodes),
            'status' => $info['status'],
            // 'thumb_url' => $this->getThumbImage($info['slug'], $info['poster_url']),
            // 'poster_url' => $this->getPosterImage($info['slug'], $info['thumb_url']),
            'is_copyright' => $info['is_copyright'],
            'trailer_url' => $info['trailer_url'] ?? "",
            'quality' => $info['quality'],
            'language' => $info['lang'],
            'episode_time' => $info['time'],
            'episode_current' => $info['episode_current'],
            'episode_total' => $info['episode_total'],
            'notify' => $info['notify'],
            'showtimes' => $info['showtimes'],
            'is_shown_in_theater' => $info['chieurap'],
        ];

        if (!$this->isExistingRecord) {
            $data['thumb_url'] = $this->getThumbImage($info['slug'], $info['poster_url']);
            $data['poster_url'] = $this->getPosterImage($info['slug'], $info['thumb_url']);
        }

        return $data;
    }

    public function getThumbImage($slug, $url)
    {
        return $this->getImage(
            $slug,
            $url,
            Option::get('should_resize_thumb', false),
            Option::get('resize_thumb_width'),
            Option::get('resize_thumb_height')
        );
    }

    public function getPosterImage($slug, $url)
    {
        return $this->getImage(
            $slug,
            $url,
            Option::get('should_resize_poster', false),
            Option::get('resize_poster_width'),
            Option::get('resize_poster_height')
        );
    }


    protected function getMovieType($info, $episodes)
    {
        return $info['type'] == 'series' ? 'series'
            : ($info['type'] == 'single' ? 'single'
                : (count(reset($episodes)['server_data'] ?? []) > 1 ? 'series' : 'single'));
    }

    protected function getMovieTypeNguonc($info, $episodes)
    {
        $type = collect($info['category']['1']['list'])->pluck('name');
        return $type->contains('Phim lẻ') ? 'single'
                : ($type->contains('Phim bộ') ? 'series'
                    : (count(reset($episodes)['items'] ?? []) > 1 ? 'series' : 'single'));
    }

    protected function getImage($slug, string $url, $shouldResize = false, $width = null, $height = null): string
    {
        if (!Option::get('download_image', false) || empty($url)) {
            return $url;
        }

        try {
            $url = strtok($url, '?');
            $filename = substr($url, strrpos($url, '/') + 1);
            $path = "images/{$slug}/{$filename}";

            if (Storage::disk('public')->exists($path) && $this->forceUpdate == false) {
                return Storage::url($path);
            }

            // Khởi tạo curl để tải về hình ảnh
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_HEADER, false);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_BINARYTRANSFER, 1);
            curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/111.0.0.0 Safari/537.36");
            $image_data = curl_exec($ch);
            curl_close($ch);

            $img = Image::make($image_data);

            if ($shouldResize) {
                $img->resize($width, $height, function ($constraint) {
                    $constraint->aspectRatio();
                });
            }

            Storage::disk('public')->put($path, null);

            $img->save(storage_path("app/public/" . $path));

            return Storage::url($path);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return $url;
        }
    }
}
