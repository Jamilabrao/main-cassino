@php
function generateGoogleFontsLinks($fonts) {
    $base_url = 'https://fonts.googleapis.com/css2?family=';
    $query = implode('&family=', array_map('urlencode', $fonts));
    return $base_url . $query . '&display=swap';
}
$googleFontsUrl = generateGoogleFontsLinks($fonts);
@endphp

<x-filament-panels::page>
    <form wire:submit="submit">
        {{ $this->form }}

        <br>
        <x-filament-panels::form.actions
            :actions="$this->getFormActions()"
        />
{{--        <x-filament::button type="submit" form="submit">--}}
{{--            Atualizar dados--}}
{{--        </x-filament::button>--}}
    </form>

    <link href="{{ $googleFontsUrl }}" rel="stylesheet">

    <style>
        [name="data.border_radius"] + label {
            background-color: hsla(0,0%,100%,.05) !important;
            border: 2px solid hsla(0,0%,100%,.1) !important;
            width: 70px !important;
            min-height: 36px !important;
            color: transparent !important;
        }
        [name="data.border_radius"]:checked + label {
            border-color: rgba(var(--c-500),var(--tw-bg-opacity)) !important;
        }
        [name="data.border_radius"][value="0px"] + label {
            border-radius: 0px !important;
        }
        [name="data.border_radius"][value="0.4rem"] + label {
            border-radius: 0.37rem;
        }
        [name="data.border_radius"][value="0.75rem"] + label {
            border-radius: 0.75rem;
        }
        [name="data.border_radius"][value="9999px"] + label {
            border-radius: 9999px;
        }
    </style>
</x-filament-panels::page>
