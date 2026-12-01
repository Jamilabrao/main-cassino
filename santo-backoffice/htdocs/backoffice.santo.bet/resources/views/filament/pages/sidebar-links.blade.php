<x-filament-panels::page>
    <form wire:submit="submit">
        {{ $this->form }}

        <x-filament::button type="submit" style="margin-top: 1.6rem">
            Save
        </x-filament::button>
    </form>

    <style>
        .icon-selector .choices__list[role="listbox"] {
            display: flex;
            flex-wrap: wrap;
            gap: 1px;
        }

        .icon-selector .choices__list--single svg {
            margin-bottom: -6px;
        }

        .fi-fo-repeater > div.flex:has([x-on\:click*="repeater-collapse"]) {
            margin-top: -33px;
            margin-left: auto;
            opacity: 0.5;
        }

        .fi-fo-repeater > div.flex:not(.hidden):has([x-on\:click*="repeater-collapse"]) + ul {
            margin-top: -12px;
        }

        .fi-fo-repeater-item .fi-fo-repeater-item-label {
            display: none;
            align-items: center;
            gap: 0.6rem;
        }
        .fi-fo-repeater-item.fi-collapsed .fi-fo-repeater-item-label {
            display: flex;
        }

        .choices img[src$=".svg"] {
            display: block;
            margin-bottom: -6px;
        }
    </style>
</x-filament-panels::page>
