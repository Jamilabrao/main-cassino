@php
    use App\Models\Config;

    $config = Config::first();
    $primary_color = $config->primary_color;
@endphp

<style>
    :root {
        --primary-color: {{ $primary_color }};
    }
</style>
