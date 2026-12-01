@php
use App\Models\Config;

$configs = Config::first();

function convertHexToRGB($hex) {
  // Remove o caractere '#' se presente
  $hex = preg_replace('/^#/', '', $hex);

  // Verifica se o valor hexadecimal é válido
  if (!preg_match('/^(?:[0-9a-fA-F]{3}){1,2}$/', $hex)) {
    return null;
  }

  // Se o valor hexadecimal tem 3 caracteres, expande para 6 caracteres
  if (strlen($hex) === 3) {
    $hex = implode('', array_map(function($char) {
      return $char . $char;
    }, str_split($hex)));
  }

  // Divide o valor hexadecimal em três partes (para R, G e B)
  $r = hexdec(substr($hex, 0, 2));
  $g = hexdec(substr($hex, 2, 4));
  $b = hexdec(substr($hex, 4, 6));

  return "$r $g $b";
}
@endphp

<!DOCTYPE html>
<html lang="en" style="--primary-color: {{ convertHexToRGB($configs->primary_color) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Seja um afiliado | {{ $configs->website_name }}</title>

    @vite(['resources/css/app.css'])
</head>
<body>
    <div class="hero__top bg-[#323637] relative z-10">
        <div class="container !py-6 flex justify-between items-center">
            <a href="/">
                <img src="{{ $configs->logomarca }}" class="hero__logo max-h-[32px]" alt="Logo">
            </a>

            <div class="flex items-center gap-4">
                <a href="{{ route('filament.app.pages.dashboard') }}" role="button" class="rounded-md px-3 py-2 text-md font-semibold text-white uppercase block hover:scale-105 active:scale-95 transition-transform">Abrir painel</a>
                <a href="{{ route('filament.app.pages.request-access') }}" role="button" class="bg-primary rounded-md px-3 py-2 text-md text-nowrap font-semibold text-black uppercase block hover:scale-105 active:scale-95 transition-transform">Quero participar</a>
            </div>
        </div>
    </div>


    <header id="hero" class="relative pt-16 md:pt-8 pb-0 md:pb-8 overflow-hidden">
        {{-- <span class="absolute w-full h-[400px] max-w-[1824px] bg-[radial-gradient(rgb(var(--primary-color)/30%),transparent_70%)] blur-[2px] top-0 left-2/4 -translate-y-2/4 -translate-x-2/4 pointer-events-none"></span> --}}

        <div class="container md:min-h-[calc(100svh-144px)] max-h-[900px] flex flex-col justify-center gap-5">
            <div class="flex items-center gap-16 md:gap-10 justify-center md:justify-between flex-col md:flex-row">

                <div class="text-center md:text-left flex flex-col items-center md:items-start">
                    <h1 class="heading text-[2.27rem] font-semibold text-primary mb-3">Seja um parceiro da</h1>
                    <img src="{{ $configs->logomarca }}" class="heading__logo h-auto max-h-[56px] md:max-h-[76px] max-w-full mb-5">
                    <p class="text-xl font-medium">E comece a transformar suas indicações em renda!</p>

                    <div class="relative w-fit mt-10 md:mt-20 mx-auto md:mx-0">
                        <a href="{{ route('filament.app.pages.request-access') }}" role="button" class="bg-primary rounded-lg px-5 py-3 text-lg font-semibold text-black uppercase block shadow-md shadow-primary/20 hover:scale-105 active:scale-95 transition-transform">Quero participar</a>

                        <x-hero-arrow class="text-primary absolute left-full ml-5 mb-3 bottom-0 w-[75px] md:w-[100px]" />
                    </div>
                </div>

                <div class="relative md:mr-20">
                    <span class="rounded-full border-2 border-primary/70 size-[380px] pointer-events-none absolute top-2/4 left-2/4 -translate-x-2/4 -translate-y-2/4 opacity-100 scale-0 transition-transform duration-[1400ms] delay-200"></span>
                    <span class="rounded-full border-2 border-primary size-[620px] pointer-events-none absolute top-2/4 left-2/4 -translate-x-2/4 -translate-y-2/4 opacity-45 scale-0 transition-transform duration-[1400ms] bg-[radial-gradient(rgb(var(--primary-color)/65%),transparent_70%)] blur-[2px]"></span>

                    <div class="max-h-[380px] md:max-h-none overflow-hidden">
                        <img src="{{ asset('/images/hero-phone.png') }}" class="max-h-[540px] h-auto relative z-[3]">
                    </div>
                </div>

            </div>

        </div>

    </header>


    <section id="flow" class="bg-neutral-900 py-16 md:py-28">
        <div class="container">
            <h1 class="text-3xl md:text-5xl font-semibold text-center mb-10">Como Funciona</h1>

            <div class="flex items-start gap-x-4 gap-y-14 flex-col md:flex-row *:flex-1">
                <div class="card space-y-2.5 rounded-xl p-5 transition-colors duration-500">
                    <x-heroicon-m-arrow-right-end-on-rectangle class="size-12 text-primary mb-4" />
                    <strong class="text-[1.7rem] font-semibold">Inscreva-se Gratuitamente</strong>
                    <p class="text-lg text-neutral-400">Cadastre-se no nosso programa de afiliados em poucos minutos através do nosso painel.</p>
                </div>

                <div class="card space-y-2.5 rounded-xl p-5 transition-colors duration-1000">
                    <x-bx-link class="size-12 text-primary mb-4" />
                    <strong class="text-[1.7rem] font-semibold">Compartilhe Seu Link</strong>
                    <p class="text-lg text-neutral-400">Receba seu link exclusivo e compartilhe nas redes sociais ou diretamente com seus contatos.</p>
                </div>

                <div class="card space-y-2.5 rounded-xl p-5 transition-colors duration-1000">
                    <x-bi-currency-dollar class="size-12 text-primary mb-4 -ml-2" />

                    <strong class="text-[1.7rem] font-semibold">Ganhe Comissões</strong>
                    <p class="text-lg text-neutral-400">A cada depósito feito pelos jogadores que você trouxer através do seu link, você receberá uma generosa comissão.</p>
                </div>
            </div>
        </div>
    </section>


    {{-- <section id="benefits" class="border-b border-neutral-700 py-16">
        <div class="container">
            <div class="flex gap-6 items-center">
                <div class="flex-1">
                    <h1 class="text-3xl md:text-5xl font-semibold mb-10">Benefícios</h1>

                    <ul class="space-y-4">
                        <li class="flex items-center gap-3">
                            <x-bi-currency-dollar class="size-7 text-primary" />
                            <strong class="text-2xl font-semibold">Comissões Generosas</strong>
                        </li>
                        <li class="flex items-center gap-3">
                            <x-bi-currency-dollar class="size-7 text-primary" />
                            <strong class="text-2xl font-semibold">Comissões Generosas</strong>
                        </li>
                    </ul>
                </div>

                <div class="bg-white rounded-xl aspect-video w-2/4"></div>
            </div>
        </div>
    </section> --}}

    <section id="faq" class="py-20">
        @php($questions = [
            'Como funciona o programa de afiliados?' => "O afiliado receberá um percentual para cada depósito gerado pelas contas referidas através do seu link de afiliado.",
            'Qual é a idade mínima para participar do programa de afiliados?' => "Para se tornar um afiliado, você deve ter pelo menos 18 anos de idade.",
            'Como se inscrever no programa de afiliados?' => "Basta criar uma conta em nosso site e solicitar acesso para participar do programa de afiliados. Reservamos o direito de aceitar ou recusar a inscrição de um afiliado sem fornecer justificativas.",
            'Como obter meu link de afiliado e rastreamento?' => "Após aprovação do cadastro, cada afiliado receberá um link exclusivo para rastreamento de suas indicações. O afiliado é responsável por garantir que o link de afiliado seja corretamente implementado em suas plataformas de divulgação. Não seremos responsável por comissões perdidas devido a erros na implementação do link de afiliado.",
            'Como posso acompanhar meus resultados?' => "Se você for aprovado no nosso programa, poderá acompanhar todos seus resultados no nosso painel exclusivo para afiliados.",
            'Como serão pagas minhas comissões?' => "O afiliado poderá solicitar um pagamento a qualquer momento através do painel de afiliado. Nossa empresa se reserva o direito de ajustar as comissões caso seja identificado abuso ou fraude no programa de afiliados.",
            'Se minha afiliação tiver resultados negativos, terei prejuízo?' => "De forma alguma, caso sua afiliação esteja com resultado negativo, você apenas não receberá a comissão."
        ])
        <div class="container">
            <h1 class="text-3xl md:text-5xl font-semibold text-center mb-3 md:mb-5">Perguntas Frequentes</h1>
            <p class="text-lg text-center opacity-80">A resposta da sua pergunta pode estar aqui:</p>

            <div class="max-w-[740px] mx-auto mt-12">
                @foreach ($questions as $question => $answer)
                    <details class="border-b border-b-neutral-500 last:border-none group">
                        <summary class="text-[1.3rem] font-medium py-6 list-none flex gap-5 justify-between items-center cursor-pointer opacity-90 hover:opacity-100 group-open:opacity-100 transition-opacity">
                            {{ $question }}
                            <span class="size-4 toggle-details"></span>
                        </summary>
                        <p class="text-neutral-200 text-lg mb-6 -mt-1.5">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>


    <section id="call-to-action" class="py-24 overflow-hidden">
        <div class="container relative">
            <div class="backdrop-blur-2xl bg-neutral-900/60 rounded-2xl border border-neutral-600/50 p-14 relative z-20 text-center">
                <h3 class="text-4xl font-semibold mb-4">Seja um parceiro da {{ $configs->website_name }}</h3>
                <p class="text-xl text-neutral-400/80 mb-8">Inscreva-se agora e comece a transformar suas indicações em renda!</p>
                <a href="{{ route('filament.app.pages.request-access') }}" role="button" class="bg-primary rounded-lg px-5 py-3 text-lg font-semibold text-black uppercase inline-block mx-auto shadow-md shadow-primary/20 hover:scale-105 active:scale-95 transition-transform">Quero participar</a>
            </div>

            <span class="backdrop-effect bg-[radial-gradient(rgb(var(--primary-color)/40%),transparent_68%)] transition-opacity duration-[1400ms] absolute -top-24 -bottom-24 -left-14 -right-14 z-10 pointer-events-none"></span>
        </div>
    </section>


    <footer class="bg-neutral-900 py-20 text-center">
        <img src="{{ $configs->logomarca }}" class="h-auto max-h-[40px] mx-auto mb-4">
        <p class="text-neutral-500 text-sm">© {{ now()->year }} {{ $configs->website_name }} - Todos os Direitos Reservados</p>
    </footer>


    <script>
        const hero = document.querySelector('#hero')
        const circles = hero.querySelectorAll('.rounded-full')

        window.addEventListener('load', () => {
            circles.forEach(element => {
                element.classList.remove('scale-0')
                element.classList.add('scale-100')
            });
        })

        onElementVisible('#flow', (section) => {
            let index = 0

            const interval = setInterval(() => {
                const prevCard = section.querySelectorAll('.card')[index - 1]
                const card = section.querySelectorAll('.card')[index]

                card?.classList.add('bg-neutral-800/50')
                prevCard?.classList.remove('bg-neutral-800/50')

                if (!card) {
                    return clearInterval(interval)
                }
                index++
            }, 500);
        })

        const backdrop = document.querySelector('.backdrop-effect')
        backdrop.classList.add('opacity-0', 'scale-0')
        onElementVisible('#call-to-action', (section) => {
            backdrop.classList.remove('opacity-0', 'scale-0')
            backdrop.classList.add('opacity-100', 'scale-100')
        })


        function onElementVisible (selector, callback) {
            let visible = false

            function onScroll() {
                var element = document.querySelector(selector);
                var windowHeight = window.innerHeight;
                var elementTop = element.offsetTop;
                var elementHeight = element.offsetHeight;
                var elementHalfHeight = elementHeight / 2;
                var elementBottom = elementTop + elementHeight;

                var isHalfVisible = elementTop < (windowHeight + window.pageYOffset - elementHalfHeight) && elementBottom > (windowHeight + window.pageYOffset - elementHalfHeight);

                if (isHalfVisible && !visible) {
                    visible = true;
                    window.removeEventListener('scroll', onScroll);

                    callback(element);
                }
            }
            window.addEventListener('scroll', onScroll, { passive: true });
        }
    </script>
</body>
</html>
