<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const lastUpdated = '08/12/2026';
const supportEmailHref =
    'https://mail.google.com/mail/?view=cm&fs=1&to=luanacarvalhomesquita@gmail.com&su=Suporte%20-%20Meu%20Neg%C3%B3cio';

const sections = [
    {
        title: 'Aceitação dos termos',
        text: 'Ao criar uma conta ou utilizar o Meu Negócio, você declara que leu e concorda com estes Termos de Uso e com a Política de Privacidade. Se não concordar, não utilize a plataforma.',
    },
    {
        title: 'O que é o Meu Negócio',
        text: 'Plataforma SaaS de controle financeiro e de comissões para pequenas empresas. Permite registrar entradas e saídas, calcular comissões por colaborador, acompanhar o lucro em um painel com gráficos, consultar análises de oportunidades e importar dados de planilhas Excel.',
    },
    {
        title: 'Conta e acesso',
        text: 'Você é responsável por manter a confidencialidade das suas credenciais e por toda atividade realizada na sua conta. Informe dados verdadeiros e atualizados e avise-nos imediatamente se suspeitar de uso não autorizado. O proprietário da empresa gerencia os dados e os usuários da sua própria empresa.',
    },
    {
        title: 'Dados da sua empresa',
        text: 'Os dados inseridos ou importados pertencem à sua empresa. Cada empresa tem seus dados isolados das demais e não são compartilhados com outras empresas. Você é responsável pela veracidade e pela licitude das informações registradas, inclusive os dados pessoais de colaboradores.',
    },
    {
        title: 'Registros financeiros e comissões',
        text: 'Os cálculos de lucro e de comissões são feitos a partir das informações registradas por você e dos percentuais que você configura. A plataforma é uma ferramenta de apoio à gestão e não substitui contabilidade, aconselhamento fiscal ou jurídico. Confira sempre os valores antes de realizar pagamentos.',
    },
    {
        title: 'Importação de arquivos',
        text: 'Ao importar planilhas, você declara ter o direito de usar esses dados. Os arquivos devem seguir o formato indicado na tela de importação. Linhas inválidas podem ser ignoradas e os registros criados podem ser editados ou removidos depois. Importar o mesmo arquivo mais de uma vez pode duplicar lançamentos.',
    },
    {
        title: 'Itens padrão do sistema',
        text: 'Toda empresa possui os itens "Não definido" (tipo de entrada, tipo de saída e colaborador), usados quando uma informação não é indicada. Esses itens são protegidos e não podem ser excluídos nem renomeados.',
    },
    {
        title: 'Uso permitido',
        text: 'É proibido usar a plataforma para fins ilícitos, tentar acessar dados de outras empresas, burlar mecanismos de segurança, sobrecarregar o serviço, realizar engenharia reversa ou enviar conteúdo malicioso. O descumprimento pode levar à suspensão ou ao encerramento da conta.',
    },
    {
        title: 'Histórico e auditoria',
        text: 'Para sua segurança, registramos o histórico de alterações realizadas na conta e logs de acesso, como data, endereço IP e resultado das tentativas de login. O tratamento desses dados está descrito na Política de Privacidade.',
    },
    {
        title: 'Disponibilidade e alterações do serviço',
        text: 'Trabalhamos para manter a plataforma disponível, mas podem ocorrer interrupções para manutenção, atualização ou por motivos fora do nosso controle. Podemos modificar, adicionar ou descontinuar funcionalidades, procurando avisar com antecedência quando a mudança for relevante.',
    },
    {
        title: 'Limitação de responsabilidade',
        text: 'O serviço é fornecido "como está". Na extensão permitida pela lei, não nos responsabilizamos por perdas decorrentes de informações incorretas inseridas pelo usuário, uso indevido das credenciais, indisponibilidade temporária ou decisões tomadas com base nos relatórios da plataforma. Recomendamos manter cópias das informações que considerar essenciais.',
    },
    {
        title: 'Encerramento',
        text: 'Você pode deixar de usar a plataforma a qualquer momento e solicitar a exclusão da conta e dos dados, conforme a Política de Privacidade. Podemos suspender ou encerrar contas que violem estes termos.',
    },
    {
        title: 'Alterações destes termos',
        text: 'Podemos atualizar estes termos para refletir mudanças no produto ou na legislação. A data da última atualização fica indicada nesta página e o uso continuado do serviço após a mudança representa a aceitação da nova versão.',
    },
    {
        title: 'Lei aplicável e contato',
        text: 'Estes termos são regidos pela legislação aplicável ao contrato, incluindo a LGPD no Brasil e o RGPD em Portugal, no que couber. Dúvidas sobre os termos podem ser enviadas pelo canal de suporte abaixo.',
    },
];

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
    <div class="min-h-screen bg-gradient-to-br from-amber-50 via-white to-orange-100 text-gray-900 dark:bg-brand-dark dark:text-foreground">
        <Head title="Termos de Uso - MEU NEGÓCIO" />

        <div class="sticky top-0 z-30 bg-white/90 dark:bg-(--brand-dark-background)/90">
            <p class="max-w-6xl mx-auto px-3 py-3 text-center text-sm font-semibold text-orange-600 lg:px-8">Condições de uso da plataforma</p>
            <div
                class="pointer-events-none absolute inset-x-0 top-full h-6 bg-gradient-to-b from-white/90 to-transparent dark:from-(--brand-dark-background)/90"
                aria-hidden="true"
            ></div>
        </div>

        <header class="max-w-6xl mx-auto px-3 pt-4 pb-4 lg:px-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-3xl sm:text-4xl font-black leading-tight text-gray-900 dark:text-foreground">Termos de Uso</h1>
                <p class="text-gray-700 mt-2 dark:text-muted-foreground">Regras para utilizar o Meu Negócio. Última atualização: {{ lastUpdated }}.</p>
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
            <section
                v-for="(section, index) in sections"
                :key="section.title"
                class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-8 dark:bg-card dark:border-border dark:shadow-none"
            >
                <div class="flex items-start gap-3">
                    <div class="h-8 w-8 shrink-0 rounded-full bg-orange-100 text-orange-700 text-sm flex items-center justify-center font-bold dark:bg-orange-500/20 dark:text-orange-300">
                        {{ index + 1 }}
                    </div>
                    <div>
                        <h2 class="text-lg sm:text-xl font-black text-primary">{{ section.title }}</h2>
                        <p class="text-sm text-gray-700 mt-1 dark:text-muted-foreground">{{ section.text }}</p>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-orange-100 rounded-2xl shadow-sm p-3 sm:p-4 md:p-8 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between dark:bg-card dark:border-border dark:shadow-none">
                <p class="text-sm text-gray-700 dark:text-muted-foreground">
                    Veja também a
                    <Link href="/politica-de-privacidade" class="font-semibold text-orange-600 hover:underline">Política de Privacidade</Link>.
                </p>
                <a
                    :href="supportEmailHref"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="self-start sm:self-auto cursor-pointer rounded-full bg-orange-500 px-4 py-2 text-sm font-semibold text-white transition-all duration-200 hover:bg-orange-600 active:scale-95"
                >
                    Falar com o suporte
                </a>
            </section>
        </main>
    </div>
</template>
