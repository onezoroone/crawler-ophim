<?php

use Illuminate\Support\Facades\Route;

// --------------------------
// Custom Backpack Routes
// --------------------------
// This route file is loaded automatically by Backpack\Base.
// Routes you generate using Backpack\Generators will be placed here.

Route::group([
    'prefix'     => config('backpack.base.route_prefix', 'admin'),
    'middleware' => array_merge(
        (array) config('backpack.base.web_middleware', 'web'),
        (array) config('backpack.base.middleware_key', 'admin')
    ),
    'namespace'  => 'Ophim\Crawler\OphimCrawler\Controllers',
], function () {
    Route::get('/plugin/ophim-crawler', 'CrawlController@showCrawlPage');
    Route::get('/plugin/nguonc-crawler', 'CrawlController@showCrawlPage1');
    Route::get('/plugin/kkphim-crawler', 'CrawlController@showCrawlPage2');
    Route::get('/plugin/all-crawler', 'CrawlController@showCrawlPage3');
    Route::get('/plugin/ophim-crawler/options', 'CrawlerSettingController@editOptions');
    Route::put('/plugin/ophim-crawler/options', 'CrawlerSettingController@updateOptions');
    Route::get('/plugin/ophim-crawler/fetch', 'CrawlController@fetch');
    Route::get('/plugin/nguonc-crawler/fetch', 'CrawlController@fetch1');
    Route::get('/plugin/kkphim-crawler/fetch', 'CrawlController@fetch2');
    Route::get('/plugin/all-crawler/fetch', 'CrawlController@fetch3');
    Route::post('/plugin/ophim-crawler/crawl', 'CrawlController@crawl');
    Route::post('/plugin/nguonc-crawler/crawl', 'CrawlController@crawl1');
    Route::post('/plugin/kkphim-crawler/crawl', 'CrawlController@crawl2');
    Route::post('/plugin/all-crawler/crawl', 'CrawlController@crawl3');
    Route::post('/plugin/ophim-crawler/get-movies', 'CrawlController@getMoviesFromParams');
    Route::post('/plugin/nguonc-crawler/get-movies', 'CrawlController@getMoviesFromParams');
    Route::post('/plugin/kkphim-crawler/get-movies', 'CrawlController@getMoviesFromParams');
});
