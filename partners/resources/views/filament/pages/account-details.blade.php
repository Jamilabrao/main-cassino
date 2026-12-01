@php

    use App\Models\User;

    $user = auth()->user();
    $code = $user->code;

    $host = request()->getHttpHost();
    $parts = explode('.', $host);

    $secondLevelDomains = ['com.br'];

    if (count($parts) > 2) {
        $lastTwoParts = $parts[count($parts) - 2] . '.' . $parts[count($parts) - 1];
        if (in_array($lastTwoParts, $secondLevelDomains)) {
            $domain = $parts[count($parts) - 3] . '.' . $lastTwoParts;
        } else {
            $domain = $lastTwoParts;
        }
    } else {
        $domain = $host;
    }

    $affiliateLink = "https://$domain/?ref=$code";

@endphp


<x-filament-panels::page>
    {{ $this->form }}

    <x-filament::section style="border-bottom-width: 0.2rem; border-bottom-color: var(--primary-color);">
          <div class="affiliate-container">
               <div class="affiliate-info">

                    <div class="affiliate-header">
                         Link de Sub-Afiliado
                    </div>
                    <div class="affiliate-description">
                         Ganhe <span style="font-weight: bold; color: var(--primary-color);">{{$user->subPercent}}%</span> de comissão sobre os ganhos de cada sub-afiliado que vier por você.
                    </div>

               </div>
               <div class="affiliate-link-container" onclick="copyLink()">

                    <div style="display: inline-flex; gap: 0.5rem">
                         <div style="color: var(--primary-color); padding-top: 0.4rem">@svg('heroicon-c-share', ['width' => '1.5rem'])</div>
                         <div class="affiliate-link-info">
                              <span>Link de sub-afiliado</span>
                              <a class="affiliate-link">{{ $affiliateLink }}</a>
                         </div>
                    </div>

                    <button class="affiliate-button">
                         @svg('heroicon-m-document-duplicate', ['width' => '1.5rem'])
                         <span style="padding-top: 0.2rem" id="buttonCopy">Copiar Link</span>
                    </button>

               </div>
        </div>

        <style>
            .affiliate-container {
                display: flex;
                justify-content: space-between;
                align-items: center;
                border-radius: 0.5rem;
                color: #fff;
                gap: 1rem;
            }

            @media (max-width: 640px) {

                .affiliate-container {
                   flex-direction: column;

                }

                .affiliate-link-container {
                flex-direction: column;
                align-items: center;
                background-color: #333;
                border-radius: 0.4rem;
                padding: 0.5rem;
                width:auto;
                gap: 1rem;
            }

            }

            .affiliate-info {
                display: flex;
                flex-direction: column;

            }

            .affiliate-header {
                color: var(--primary-color);
                font-size: 1rem;
                font-weight: bold;
            }

            .affiliate-description {
               font-size: 1rem;

            }

            .affiliate-link-container {
                display: flex;
                align-items: center;
                background-color: #333;
                border-radius: 0.4rem;
                padding: 0.5rem;
                width:auto;
            }

            .affiliate-link-info {
                display: flex;
                flex-direction: column;
                margin-right: 0.9rem;
            }

            .affiliate-link-info span {
               font-size: 0.7rem;
                color: #ccc;
                margin-bottom: 0.25rem;
            }

            .affiliate-link {
                color: var(--primary-color);
                text-decoration: none;
                font-size: 0.8rem;
            }

            .affiliate-button {
                background-color: var(--primary-color);;
                border: none;
                border-radius: 0.4rem;
                color: rgb(24, 24, 27);
                font-weight: bold;
                padding: 0.5rem 1rem;
                cursor: pointer;
                font-size: 0.9rem;
                display:flex;
                gap:0.2rem
            }
        </style>

        <script>
               function copyLink() {
                    const link = document.querySelector('.affiliate-link');
                    const buttonCopy = document.getElementById('buttonCopy');

                    const input = document.createElement('input');
                    input.setAttribute('value', link.textContent);
                    document.body.appendChild(input);

                    input.select();
                    input.setSelectionRange(0, 99999);

                    document.execCommand('copy');
                    document.body.removeChild(input);

                    buttonCopy.innerText = 'Link copiado';
                    setTimeout(() => {
                        buttonCopy.innerText = "Copiar Link";
                    }, 4000);
               }
     </script>

    </x-filament::section>
</x-filament-panels::page>
