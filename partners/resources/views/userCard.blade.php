@include('partials.styles')

@php
    $configs = \App\Models\Config::first();
    $user = auth()->user();
    $referPercent = $user->referPercent + $user->referFake;

    $myLink = $configs->websiteurl . "?ref=" . $user->code;
@endphp

<x-filament::section style="margin: -0.5rem;">

    <div class="section__user-infos">

        <img src="/images/perfil.png" width="60rem" class="user-infos__avatar">

        <div style="max-width: 100%; overflow: hidden; text-overflow: ellipsis;">
            <span style="white-space: nowrap; font-weight: bolder;"> {{$user->name}}</span>
            <span style="font-size: 0.8rem"> {{$user->email}} </span>
            <x-filament::badge size="sm" style="margin-top: 0.4rem">
                {{$referPercent}}% RevShare
            </x-filament::badge>
            <x-filament::badge size="sm" style="margin-top: 0.4rem">
                R$ {{$user->value_cpa}} CPA
            </x-filament::badge>
        </div>
    </div>

    <div class="section__button" style="background-color: var(--primary-color); color: #000">
        @svg('uni-wallet-o', ['width' => '1.5rem'])

        <span>R$ {{ number_format($user->referRewards, 2, ',', '.') }}</span>
    </div>

    <div class="section__button" style="border: 1px solid rgb(255 255 255 / 20%); padding: 0.4rem 0.8rem;" onclick="copyAffiliationLink('{{ $myLink }}')">
        @svg('uni-link-o', ['width' => '1.8rem'])

        <div>
            <div class="my-link__label">Seu código:</div>
            <input
                type="text"
                id="my-affiliation-link"
                readonly
                value="{{ $user->code }}"
                style="border: none; background-color: transparent; outline: none; box-shadow: none; color: inherit; font-size: inherit; font-weight: inherit; width: 100%;padding:0"
            >
        </div>

        <button class="" title="Copiar seu link">
            @svg('heroicon-m-document-duplicate', ['width' => '1.5rem'])
       </button>
    </div>

    <style>
        .section__user-infos {
            display:flex;
            margin-bottom: 1rem;
            gap:0.5rem;
            margin-left: -0.3rem;
            align-items: center
        }
        .user-infos__avatar {
            border-radius: 50%;
            flex-shrink: 0;
        }

        .section__button {
            border: 1px solid rgb(255 255 255 / 20%);
            border-radius: 0.5rem;
            padding: 0.5rem 0.8rem;
            margin-top: 0.9rem;
            align-items: center;
            font-size: 1rem;
            font-weight: bold;
            width:100%;
            display:flex;
            gap:0.5rem
        }

        .my-link__label {
            font-size: 0.62rem;
            font-weight: normal;
            margin-bottom: -4px
        }
    </style>

<script>
function copyAffiliationLink(link) {
    const linkInput = document.getElementById('my-affiliation-link');

    if (navigator.clipboard) {
        navigator.clipboard.writeText(link)
            .then(() => {
                new FilamentNotification()
                    .title('Link de afiliado copiado')
                    .success()
                    .seconds(3)
                    .send();
            })
            .catch(err => {
                console.error('Erro ao copiar o texto: ', err);
            });
    } else {
        const input = document.createElement('input');
        input.setAttribute('value', link);
        document.body.appendChild(input);

        input.select();
        input.setSelectionRange(0, 99999);

        document.execCommand('copy');
        document.body.removeChild(input);

        new FilamentNotification()
            .title('Link de afiliado copiado')
            .success()
            .seconds(3)
            .send();
    }
}
</script>
</x-filament::section>
