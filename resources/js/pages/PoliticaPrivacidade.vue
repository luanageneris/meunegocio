<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const lastUpdated = '07/12/2026';
const privacyEmailHref = 'https://mail.google.com/mail/?view=cm&fs=1&to=luanacarvalhomesquita@gmail.com&su=Solicita%C3%A7%C3%A3o%20de%20privacidade&body=Por%20favor,%20informe:%0D%0A-%20Email%20de%20contato:%0D%0A-%20Empresa%20(ou%20CNPJ/NIF):%0D%0A-%20Direito%20que%20deseja%20exercer:%0D%0A-%20Detalhes%20da%20solicita%C3%A7%C3%A3o:%0D%0A';

const page = usePage();
const isAuthenticated = computed(() => {
    const props = page.props as { auth?: { user?: unknown } };
    return Boolean(props.auth?.user);
});

const handleBack = () => {
    if (isAuthenticated.value) {
        if (window.history.length > 1) {
            window.history.back();
            return;
        }

        router.visit('/');
        return;
    }

    router.visit('/login');
};
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-amber-50 via-white to-orange-100 text-gray-900 dark:bg-brand-dark dark:text-foreground dark:[&_.bg-orange-100]:bg-orange-500/20 dark:[&_.bg-orange-50]:bg-orange-500/10 dark:[&_.border-orange-100]:border-border dark:[&_.text-gray-700]:text-muted-foreground dark:[&_.text-gray-800]:text-foreground dark:[&_.text-gray-900]:text-foreground dark:[&_.text-orange-700]:text-orange-300 [&_.p-4]:p-3 [&_h2.text-gray-900]:text-primary dark:[&_h2.text-gray-900]:text-primary [&_.text-2xl]:text-lg sm:[&_.text-2xl]:text-xl [&_.text-lg]:text-base [&_.text-gray-700]:text-sm [&_.text-gray-800]:text-sm [&_.h-10]:h-8 [&_.w-10]:w-8 [&_.h-10]:text-sm [&_.h-10]:self-start [&_.h-10]:shrink-0">
        <Head title="Política de Privacidade - MEU NEGÓCIO" />

        <div class="sticky top-0 z-30 bg-white/90 dark:bg-(--brand-dark-background)/90">
            <p class="max-w-6xl mx-auto px-3 py-3 text-center text-sm font-semibold text-orange-600 lg:px-8">Privacidade e proteção de dados</p>
            <div
                class="pointer-events-none absolute inset-x-0 top-full h-6 bg-gradient-to-b from-white/90 to-transparent dark:from-(--brand-dark-background)/90"
                aria-hidden="true"
            ></div>
        </div>

        <header class="max-w-6xl mx-auto px-3 pt-4 pb-4 lg:px-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl sm:text-4xl font-black leading-tight text-gray-900">Política de Privacidade</h1>
                <p class="text-gray-700 mt-2">Como tratamos dados pessoais no Meu Negócio, com isolamento por empresa e segurança desde o design.</p>
            </div>
            <div class="fixed inset-x-0 bottom-0 z-40 p-3 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] sm:static sm:p-0 sm:pb-0 sm:self-auto">
                <button
                    type="button"
                    class="w-full sm:w-auto cursor-pointer rounded-xl bg-orange-500 px-6 py-3 text-center font-semibold text-white shadow-lg transition-all duration-200 hover:bg-orange-600 hover:shadow-xl active:scale-95 dark:bg-orange-600 dark:hover:bg-orange-500"
                    @click="handleBack"
                >
                    Voltar
                </button>
            </div>
        </header>

        <main class="w-full min-w-0 max-w-6xl mx-auto px-3 pb-24 sm:pb-8 lg:px-8 space-y-4 overflow-x-clip">
            <section class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-12 dark:bg-card dark:border-border dark:shadow-none">
                <div class="grid md:grid-cols-3 gap-6">
                    <div class="p-4 rounded-xl bg-orange-50 border border-orange-100">
                        <p class="text-sm text-orange-700 font-semibold">Controladora</p>
                        <p class="text-lg font-bold text-gray-900">Meu Negócio (plataforma SaaS)</p>
                        <p class="text-sm text-gray-700 mt-1">Controla o tratamento de dados dos usuários e empresas que utilizam o serviço.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-orange-50 border border-orange-100">
                        <p class="text-sm text-orange-700 font-semibold">Compromisso</p>
                        <p class="text-lg font-bold text-gray-900">Respeito à legislação aplicável</p>
                        <p class="text-sm text-gray-700 mt-1">Aplicamos princípios de privacidade por padrão e por design, com transparência e controle do titular.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-orange-50 border border-orange-100">
                        <p class="text-sm text-orange-700 font-semibold">Última atualização</p>
                        <p class="text-lg font-bold text-gray-900">{{ lastUpdated }}</p>
                        <p class="text-sm text-gray-700 mt-1">Revisamos sempre que houver mudanças relevantes no produto ou na lei.</p>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-12 space-y-4 dark:bg-card dark:border-border dark:shadow-none">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold">1</div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-foreground">Quais dados coletamos</h2>
                        <p class="text-gray-700 dark:text-muted-foreground">Coletamos somente o necessário para operar o serviço e cumprir obrigações legais.</p>
                    </div>
                </div>
                <div class="grid md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Dados de conta</p>
                        <p class="text-gray-800">Nome, e-mail, autenticação (incluindo login Google), papel (root/colaborador) e preferências.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Dados da empresa</p>
                        <p class="text-gray-800">Informações cadastrais da empresa e metadados de configuração.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Registros operacionais</p>
                        <p class="text-gray-800">Entradas, saídas, comissões, escalas, fechamentos diários e arquivos importados (Excel).</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Logs e segurança</p>
                        <p class="text-gray-800">Logs de acesso, tentativas de login com sucesso e falha, endereço IP, localização aproximada por IP e eventos relevantes para auditoria e prevenção de fraude.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Localização para feriados</p>
                        <p class="text-gray-800">Com seu consentimento, guardamos o país, a região e a cidade escolhidos manualmente para mostrar feriados. Não coletamos coordenadas nem usamos GPS para esta função. Você pode retirar o consentimento e remover essa localização em Minha Conta.</p>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-12 space-y-6 dark:bg-card dark:border-border dark:shadow-none">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold">2</div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-foreground">Como usamos os dados</h2>
                        <p class="text-gray-700 dark:text-muted-foreground">Tratamos dados pessoais apenas para operar a plataforma, prestar suporte e cumprir obrigações legais.</p>
                    </div>
                </div>
                <div class="grid md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Execução do contrato</p>
                        <p class="text-gray-800">Criar contas, autenticar usuários, operar dashboards, calcular comissões e manter registros financeiros.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Segurança e prevenção a fraudes</p>
                        <p class="text-gray-800">Monitorar acesso, detectar uso indevido, aplicar isolamento por empresa, responder a incidentes e bloquear tentativas excessivas de login por período de segurança.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Suporte</p>
                        <p class="text-gray-800">Responder solicitações por meio do canal de atendimento da plataforma e manter histórico de atendimento.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Feriados</p>
                        <p class="text-gray-800">Consultamos dados por país e ano nas fontes OpenHolidays e BrasilAPI, sem enviar identificadores de usuários ou coordenadas. Para validar municípios brasileiros, utilizamos o catálogo público Municípios Brasileiros, de Kelvin S. do Prado (licença MIT). Os resultados compartilhados são armazenados separadamente da preferência individual; podem ser incompletos. Dados OpenHolidays: licença ODbL.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Obrigação legal</p>
                        <p class="text-gray-800">Cumprir requisitos legais e regulatórios aplicáveis, com retenção mínima necessária.</p>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-12 space-y-6 dark:bg-card dark:border-border dark:shadow-none">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold">3</div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-foreground">Bases legais</h2>
                        <p class="text-gray-700 dark:text-muted-foreground">Fundamentamos cada tratamento nos princípios de necessidade, transparência e segurança.</p>
                    </div>
                </div>
                <div class="grid md:grid-cols-3 gap-4">
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Execução do contrato</p>
                        <p class="text-gray-800">Operar a conta, autenticar, processar registros financeiros e entregar funcionalidades contratadas.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Legítimo interesse</p>
                        <p class="text-gray-800">Prevenir fraude, manter segurança da conta (incluindo análise de tentativas de login com IP e localização aproximada), melhorar o serviço e equilibrar direitos do titular com salvaguardas.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Consentimento</p>
                        <p class="text-gray-800">Para funcionalidades opcionais (ex.: analytics não essenciais). Você pode revogar a qualquer momento.</p>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-12 space-y-6 dark:bg-card dark:border-border dark:shadow-none">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold">4</div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-foreground">Direitos do titular</h2>
                        <p class="text-gray-700 dark:text-muted-foreground">Você pode exercer seus direitos a qualquer momento pelos canais indicados.</p>
                    </div>
                </div>
                <div class="grid md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Transparência</p>
                        <ul class="list-disc list-inside text-gray-800 space-y-2 mt-2">
                            <li>Confirmação e acesso aos dados que tratamos sobre você.</li>
                            <li>Informação clara sobre finalidades e compartilhamentos.</li>
                        </ul>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Controle</p>
                        <ul class="list-disc list-inside text-gray-800 space-y-2 mt-2">
                            <li>Correção ou atualização de dados.</li>
                            <li>Eliminação ou anonimização quando cabível.</li>
                            <li>Portabilidade quando tecnicamente viável.</li>
                            <li>Revogação de consentimento e oposição a tratamentos baseados em interesse legítimo.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-12 space-y-6 dark:bg-card dark:border-border dark:shadow-none">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold">5</div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-foreground">Compartilhamento e transferências</h2>
                        <p class="text-gray-700 dark:text-muted-foreground">Não vendemos nem compartilhamos dados pessoais com terceiros para fins comerciais. Se um dia precisarmos compartilhar, faremos apenas o mínimo necessário, com base legal, contrato adequado e, quando exigido, consentimento prévio.</p>
                    </div>
                </div>
                <div class="grid md:grid-cols-3 gap-4">
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Operação segura</p>
                        <p class="text-gray-800">Quando usamos fornecedores (ex.: hospedagem, e-mail transacional), exigimos cláusulas de proteção de dados, minimização e controles de segurança.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Consentimento quando necessário</p>
                        <p class="text-gray-800">Qualquer compartilhamento opcional (ex.: analytics não essencial) só ocorre com aviso claro e possibilidade de recusa.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100 bg-orange-50">
                        <p class="text-sm font-semibold text-orange-700">Transferências</p>
                        <p class="text-gray-800">Caso haja transferência de dados para outra jurisdição, aplicamos salvaguardas contratuais e técnicas adequadas.</p>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-12 space-y-6 dark:bg-card dark:border-border dark:shadow-none">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold">6</div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-foreground">Retenção, segurança e multi-tenant</h2>
                        <p class="text-gray-700 dark:text-muted-foreground">Protegemos dados por design e os mantemos apenas pelo tempo necessário.</p>
                    </div>
                </div>
                <div class="grid md:grid-cols-3 gap-4">
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Isolamento por empresa</p>
                        <p class="text-gray-800">Cada registro possui <span class="font-semibold">company_id</span> e middleware de isolamento garante que usuários vejam somente dados da sua empresa.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Segurança</p>
                        <p class="text-gray-800">Criptografia em trânsito (HTTPS), controle de acesso por perfil root/colaborador e logs de auditoria.</p>
                    </div>
                    <div class="p-4 rounded-xl border border-orange-100">
                        <p class="text-sm font-semibold text-orange-700">Retenção</p>
                        <p class="text-gray-800">Mantemos dados enquanto a conta estiver ativa e conforme exigências legais. Logs de segurança e auditoria (incluindo eventos de login) são retidos pelo tempo necessário para investigação e conformidade. Após encerramento, dados são eliminados ou anonimizados quando permitido.</p>
                    </div>
                </div>
            </section>

            <section id="cookies" class="scroll-mt-6 bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-12 space-y-4 dark:bg-card dark:border-border dark:shadow-none">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold">7</div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-foreground">Cookies e rastreamento</h2>
                        <p class="text-gray-700 dark:text-muted-foreground">Usamos cookies de sessão e segurança para autenticação e proteção das requisições. Também utilizamos cookies e armazenamento local para lembrar escolhas como tema, modo de privacidade e a opção de manter o acesso conectado. As últimas escolhas ficam salvas neste navegador até você alterá-las ou limpar os dados locais.</p>
                    </div>
                </div>
                <p class="text-gray-700 dark:text-muted-foreground">Atualmente, não usamos cookies de publicidade nem de análise de navegação. Se esses recursos forem adicionados, deverão permanecer desativados até que você escolha ativá-los, com possibilidade de recusa e revogação.</p>
                <p class="text-gray-700 dark:text-muted-foreground">O aviso aparece após 5 segundos na página de login, caso ainda não tenha sido confirmado. O botão “Entendi” apenas salva uma confirmação de leitura neste navegador, até que você limpe o armazenamento ou o aviso seja atualizado. Fechar o aviso ou continuar navegando não representa consentimento para usos opcionais.</p>
                <p class="text-gray-700 dark:text-muted-foreground">Durante a recuperação de acesso, guardamos temporariamente o e-mail na sessão da aba para preencher a recuperação e o login ao retornar, inclusive após enviar o pedido. O rascunho de cada transferência é removido ao preencher o destino. A senha não é transferida e o e-mail não é incluído na URL.</p>
                <p class="text-gray-700 dark:text-muted-foreground">O acesso expira após 15 minutos de inatividade, inclusive com “Manter conectado” ativado e com a página fechada. Essa regra é verificada no servidor; o cookie de atividade é criptografado, protegido contra leitura por JavaScript e vinculado à conta e ao identificador de acesso persistente.</p>
                <p class="text-gray-700 dark:text-muted-foreground">Você pode excluir cookies e dados locais nas configurações do navegador. Isso pode encerrar sua sessão e redefinir suas preferências; bloquear cookies de sessão pode impedir o login.</p>
            </section>

            <section class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-12 space-y-4 dark:bg-card dark:border-border dark:shadow-none">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-orange-100 text-orange-700 flex items-center justify-center font-bold">8</div>
                    <div>
                        <h2 class="text-2xl font-black text-gray-900 dark:text-foreground">Como exercer seus direitos</h2>
                        <p class="text-gray-700 dark:text-muted-foreground">Envie sua solicitação pelo canal de suporte. Responderemos dentro dos prazos legais aplicáveis e com transparência.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a
                        :href="privacyEmailHref"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex cursor-pointer items-center rounded-xl border border-primary bg-transparent px-6 py-3 font-semibold text-primary transition-all duration-200 hover:bg-primary/10 hover:shadow-md active:scale-95"
                    >
                        Enviar e-mail
                    </a>
                    <p class="text-sm text-gray-700">Será aberto o Gmail para você enviar sua solicitação diretamente para o e-mail do responsável.</p>
                </div>
            </section>
        </main>
    </div>
</template>
