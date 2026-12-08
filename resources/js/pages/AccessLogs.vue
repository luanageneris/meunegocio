<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { CalendarDays, CalendarRange, CircleHelp, Download, LoaderCircle, RefreshCw } from 'lucide-vue-next';
import { useAuth } from '@/composables/useAuth';
import { usePrivacy } from '@/composables/usePrivacy';
import Sidebar from '@/components/Sidebar.vue';
import FixedPageHeaderTitle from '@/components/FixedPageHeaderTitle.vue';
import { Skeleton } from '@/components/ui/skeleton';
import SensitiveValue from '@/components/SensitiveValue.vue';
import AccessLineChart from '@/components/AccessLineChart.vue';
import AppTooltip from '@/components/AppTooltip.vue';
import AppSelect from '@/components/AppSelect.vue';
import Footer from '@/components/Footer.vue';

interface AccessLog {
    id: number;
    user_id: number;
    user_name: string;
    user_email: string;
    ip_address: string;
    user_agent: string;
    status: 'success' | 'failed' | 'denied';
    method: string | null;
    endpoint: string | null;
    attempted_at: string;
    created_at: string;
}

const props = defineProps<{ securityAlertEmail: string | null }>();
const auth = useAuth();
const { isPrivacyMode } = usePrivacy();
const logs = ref<AccessLog[]>([]);
const isLoading = ref(true);
const hasLoadedLogs = ref(false);
const currentPage = ref(1);
const totalPages = ref(1);
const statistics = ref<{ daily: { date: string; count: number }[]; monthly: { month: string; count: number }[] } | null>(null);
const isStatisticsLoading = ref(true);
const statisticsError = ref('');
const logsError = ref('');
const exportError = ref('');
const isExporting = ref(false);
const statusFilter = ref<'all' | 'failed'>('all');
const selectedMonth = ref(0);
const selectedYear = ref(0);
const monthOptions = [
    { value: 0, label: 'Todos os meses' },
    { value: 1, label: 'Janeiro' },
    { value: 2, label: 'Fevereiro' },
    { value: 3, label: 'Março' },
    { value: 4, label: 'Abril' },
    { value: 5, label: 'Maio' },
    { value: 6, label: 'Junho' },
    { value: 7, label: 'Julho' },
    { value: 8, label: 'Agosto' },
    { value: 9, label: 'Setembro' },
    { value: 10, label: 'Outubro' },
    { value: 11, label: 'Novembro' },
    { value: 12, label: 'Dezembro' },
];
const yearOptions = computed(() => {
    const center = selectedYear.value || new Date().getFullYear();
    return [
        { value: 0, label: 'Todos' },
        ...Array.from({ length: 5 }, (_, index) => center - 2 + index)
            .filter((year) => year >= 2000 && year <= 2100)
            .map((year) => ({ value: year, label: String(year) })),
    ];
});
const createYearOption = (query: string) => {
    if (!/^\d{4}$/.test(query)) return null;
    const year = Number(query);
    return year >= 2000 && year <= 2100 ? { value: year, label: query } : null;
};
const loadController = new AbortController();
const securityAlertMessage = computed(() => {
    const email = props.securityAlertEmail?.trim();
    const recipient = email
        ? `A aplicação tenta enviar um alerta para ${isPrivacyMode.value ? '•••••' : email} ao detectar`
        : 'O e-mail para alertas de segurança não está configurado. São monitoradas';
    return `${recipient} tentativas de acesso a .env e variantes, .git, .aws/credentials, credentials.json ou wp-config.php. Alertas repetidos do mesmo IP e tipo de arquivo são limitados a um a cada 10 minutos. Bloqueios anteriores à aplicação não geram alerta.`;
});

const accessLogQuery = (page?: number) => {
    const params = new URLSearchParams();
    if (page !== undefined) params.set('page', String(page));
    if (statusFilter.value === 'failed') params.set('status', 'failed');
    if (selectedMonth.value) params.set('month', String(selectedMonth.value));
    if (selectedYear.value) params.set('year', String(selectedYear.value));
    const query = params.toString();
    return query ? `?${query}` : '';
};

const dailyLabels = computed(() => statistics.value?.daily.map(({ date }) => {
    const [, month, day] = date.split('-');
    return `${day}/${month}`;
}) ?? []);
const monthlyLabels = computed(() => statistics.value?.monthly.map(({ month }) => {
    const [year, monthNumber] = month.split('-');
    return `${monthNumber}/${year}`;
}) ?? []);

const fetchStatistics = async () => {
    isStatisticsLoading.value = true;
    statisticsError.value = '';
    try {
        const response = await fetch('/api/admin/access-logs/statistics', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            signal: loadController.signal,
        });
        if (!response.ok) throw new Error('Não foi possível carregar os gráficos de acesso.');
        const payload = await response.json();
        statistics.value = payload.data;
    } catch (error) {
        if (loadController.signal.aborted) return;
        console.error('Erro ao carregar gráficos de acesso:', error);
        statisticsError.value = 'Não foi possível carregar os gráficos de acesso. Tente novamente.';
    } finally {
        isStatisticsLoading.value = false;
    }
};

const masterEmail = 'admin@meunegocio.cloud';
const currentUserEmail = computed(() => auth.user.value?.email?.toLowerCase() ?? '');

const formatDate = (value: string | null) => {
    if (!value) return '-';

    const dateValue = new Date(value);
    if (Number.isNaN(dateValue.getTime())) return '-';

    return dateValue.toLocaleString('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
};

const getStatusLabel = (status: string) => {
    if (status === 'success') return 'Sucesso';
    return status === 'denied' ? 'Acesso negado' : 'Falha';
};

const getStatusColor = (status: string) => {
    if (status === 'success') return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-200';
    if (status === 'denied') return 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-200';
    return 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-200';
};

const fetchLogs = async (page = 1) => {
    isLoading.value = true;
    logsError.value = '';
    try {
        const response = await fetch(`/api/admin/access-logs${accessLogQuery(page)}`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            signal: loadController.signal,
        });

        const payload = await response.json();

        if (!response.ok) throw new Error('Não foi possível carregar os logs de acesso.');
        logs.value = payload.data;
        currentPage.value = payload.pagination.current_page;
        totalPages.value = payload.pagination.last_page;
        hasLoadedLogs.value = true;
    } catch (error) {
        if (loadController.signal.aborted) return;
        console.error('Erro ao carregar logs:', error);
        logsError.value = 'Não foi possível carregar os logs de acesso. Tente novamente.';
    } finally {
        isLoading.value = false;
    }
};

const setStatusFilter = (status: 'all' | 'failed') => {
    if (statusFilter.value === status) return;
    statusFilter.value = status;
    currentPage.value = 1;
    fetchLogs();
};

const goToPage = (page: number) => {
    if (page >= 1 && page <= totalPages.value) {
        currentPage.value = page;
        fetchLogs(page);
    }
};

const refreshLogs = () => {
    currentPage.value = 1;
    fetchLogs();
};

const changePeriod = () => {
    currentPage.value = 1;
    fetchLogs();
};

const exportLogs = async () => {
    if (isExporting.value) return;
    isExporting.value = true;
    exportError.value = '';
    try {
        const response = await fetch(`/api/admin/access-logs/export${accessLogQuery()}`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
        });

        if (!response.ok) throw new Error('Não foi possível exportar os logs de acesso.');
        const blob = await response.blob();
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `logs-de-acesso-${new Date().toISOString().split('T')[0]}.xlsx`;
        link.click();
        window.URL.revokeObjectURL(url);
    } catch (error) {
        console.error('Erro ao exportar logs:', error);
        exportError.value = 'Não foi possível exportar os logs de acesso. Tente novamente.';
    } finally {
        isExporting.value = false;
    }
};

onMounted(async () => {
    await auth.fetchCurrentUser();

    if (loadController.signal.aborted) return;

    if (!auth.isAuthenticated.value) {
        window.location.href = '/login';
        return;
    }

    if (currentUserEmail.value !== masterEmail) {
        window.location.href = '/dashboard';
        return;
    }

    fetchLogs();
    fetchStatistics();
});

onUnmounted(() => loadController.abort());
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-amber-50 to-orange-100 dark:bg-brand-dark flex flex-col overflow-x-clip">
        <Head title="Registros de Acesso - MEU NEGÓCIO" />

        <Sidebar active-route="admin-access-logs" />

        <div class="admin-page-content flex-1 min-w-0 lg:ml-64 transition-all duration-300 overflow-x-clip flex flex-col">
            <FixedPageHeaderTitle
                title="Registros de Acesso"
                subtitle="Monitore tentativas de acesso ao sistema por IP e usuário"
            />

            <main class="w-full min-w-0 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-2 pb-8 flex-1 overflow-x-clip">
                <section class="mb-6 rounded-xl border border-amber-100 bg-white p-3 shadow-lg dark:border-slate-700 dark:bg-slate-900 sm:p-6">
                    <div class="flex items-center gap-1">
                        <h2 class="text-xl font-semibold text-gray-900 dark:text-slate-100">Evolução dos acessos</h2>
                        <AppTooltip content="Inclui tentativas de login registradas e acessos negados às rotas. Datas em UTC; o dia e o mês atuais estão em andamento." side="bottom" align="start" clickable>
                            <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-gray-600 transition hover:bg-amber-50 dark:text-slate-300 dark:hover:bg-slate-800" aria-label="Sobre evolução dos acessos">
                                <CircleHelp class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </AppTooltip>
                    </div>
                    <div v-if="isStatisticsLoading" class="mt-6 space-y-8" role="status">
                        <span class="sr-only">Carregando gráficos de acesso...</span>
                        <div v-for="chart in 2" :key="chart" class="space-y-3" aria-hidden="true">
                            <Skeleton class="h-5 w-56 max-w-full motion-reduce:animate-none" />
                            <Skeleton class="h-72 w-full motion-reduce:animate-none" />
                            <Skeleton class="h-4 w-36 motion-reduce:animate-none" />
                        </div>
                    </div>
                    <div v-else-if="statisticsError" class="mt-6 text-sm text-red-700 dark:text-red-300" role="alert">
                        {{ statisticsError }}
                        <button type="button" class="ml-2 underline cursor-pointer" @click="fetchStatistics">Tentar novamente</button>
                    </div>
                    <div v-else-if="statistics" class="mt-6 space-y-8">
                        <div>
                            <h3 class="mb-3 flex items-center gap-2 font-semibold text-gray-800 dark:text-slate-200">
                                <CalendarDays class="h-4 w-4 shrink-0 text-orange-600 dark:text-orange-300" aria-hidden="true" />
                                Acessos por dia — últimos 30 dias
                            </h3>
                            <AccessLineChart title="Tentativas de acesso por dia nos últimos 30 dias" :labels="dailyLabels" :counts="statistics.daily.map(item => item.count)" min-width="1500px" />
                        </div>
                        <div>
                            <h3 class="mb-3 flex items-center gap-2 font-semibold text-gray-800 dark:text-slate-200">
                                <CalendarRange class="h-4 w-4 shrink-0 text-orange-600 dark:text-orange-300" aria-hidden="true" />
                                Acessos por mês — últimos 12 meses
                            </h3>
                            <AccessLineChart title="Tentativas de acesso por mês nos últimos 12 meses" :labels="monthlyLabels" :counts="statistics.monthly.map(item => item.count)" min-width="720px" />
                        </div>
                    </div>
                </section>
                <div class="bg-white dark:bg-slate-900 rounded-xl shadow-lg border border-blue-200/70 dark:border-slate-700">
                    <div class="p-3 sm:p-6">
                        <!-- Header -->
                        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                            <div>
                                <p class="text-xs uppercase tracking-wide text-orange-500 dark:text-amber-300 font-semibold">Segurança</p>
                                <h2 class="text-xl font-semibold text-gray-900 dark:text-slate-100">Histórico de acessos</h2>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="order-2 sm:order-1">
                                    <AppTooltip :content="securityAlertMessage" side="bottom" clickable>
                                        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-gray-600 transition hover:bg-amber-50 dark:text-slate-300 dark:hover:bg-slate-800" aria-label="Informações sobre alertas de segurança">
                                            <CircleHelp class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </AppTooltip>
                                </div>
                                <div class="order-1 flex items-center gap-2 sm:order-2">
                                    <button
                                        type="button"
                                        :disabled="isLoading"
                                        :aria-busy="isLoading"
                                        @click="refreshLogs"
                                        class="inline-flex items-center gap-2 rounded-lg border border-current bg-white px-3 py-2 text-sm font-medium text-orange-700 transition hover:bg-orange-50 active:scale-[0.99] disabled:opacity-60 dark:bg-slate-900 dark:text-orange-200 dark:hover:bg-orange-500/10"
                                    >
                                        <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': isLoading }" aria-hidden="true" />
                                        Atualizar
                                    </button>
                                    <button
                                        v-if="!logsError && logs.length > 0"
                                        type="button"
                                        :disabled="isExporting || isLoading"
                                        :aria-busy="isExporting"
                                        @click="exportLogs"
                                        class="inline-flex items-center gap-2 rounded-lg border border-current bg-white px-3 py-2 text-sm font-medium text-orange-700 transition hover:bg-orange-50 active:scale-[0.99] disabled:opacity-60 dark:bg-slate-900 dark:text-orange-200 dark:hover:bg-orange-500/10"
                                    >
                                        <LoaderCircle v-if="isExporting" class="h-4 w-4 animate-spin" aria-hidden="true" />
                                        <Download v-else class="h-4 w-4" aria-hidden="true" />
                                        {{ isExporting ? 'Exportando...' : 'Exportar' }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4 flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar histórico por status">
                            <button
                                v-for="filter in [{ value: 'all', label: 'Todos' }, { value: 'failed', label: 'Falha' }] as const"
                                :key="filter.value"
                                type="button"
                                :disabled="isLoading"
                                :aria-pressed="statusFilter === filter.value"
                                :class="[
                                    'rounded-full px-4 py-1.5 text-sm font-medium transition disabled:opacity-60',
                                    statusFilter === filter.value
                                        ? 'bg-orange-500 text-white'
                                        : 'bg-orange-100 text-orange-700 hover:bg-orange-200 dark:bg-slate-800 dark:text-orange-200 dark:hover:bg-slate-700',
                                ]"
                                @click="setStatusFilter(filter.value)"
                            >{{ filter.label }}</button>
                            <div class="grid w-full grid-cols-3 gap-2 sm:flex sm:w-auto">
                                <div class="col-span-2 min-w-0 sm:w-40">
                                    <AppSelect
                                        v-model="selectedMonth"
                                        label="Mês"
                                        searchable
                                        :disabled="isLoading"
                                        :options="monthOptions"
                                        class="w-full text-sm disabled:opacity-60"
                                        @update:model-value="changePeriod"
                                    />
                                </div>
                                <div class="access-log-year min-w-0 sm:w-36">
                                    <AppSelect
                                        v-model="selectedYear"
                                        label="Ano"
                                        searchable
                                        :disabled="isLoading"
                                        :options="yearOptions"
                                        :create-input-option="createYearOption"
                                        class="w-full text-sm disabled:opacity-60"
                                        @update:model-value="changePeriod"
                                    />
                                </div>
                            </div>
                        </div>

                        <p v-if="exportError" class="mb-4 text-sm text-red-700 dark:text-red-300" role="alert">{{ exportError }}</p>
                        <div v-if="logsError" class="text-sm text-red-700 dark:text-red-300" role="alert">
                            {{ logsError }}
                            <button type="button" class="ml-2 underline cursor-pointer" @click="fetchLogs(currentPage)">Tentar novamente</button>
                        </div>

                        <div v-else class="relative min-h-28 space-y-4" :aria-busy="isLoading">
                            <div v-if="isLoading && !hasLoadedLogs" role="status">
                                <span class="sr-only">Carregando registros de acesso...</span>
                                <div class="hidden space-y-3 rounded-xl border border-amber-100 p-4 dark:border-slate-700 md:block" aria-hidden="true">
                                    <div v-for="row in 4" :key="row" class="grid grid-cols-5 gap-4 py-2">
                                        <Skeleton v-for="cell in 5" :key="cell" class="h-4 w-full motion-reduce:animate-none" />
                                    </div>
                                </div>
                                <div class="space-y-3 md:hidden" aria-hidden="true">
                                    <div v-for="card in 3" :key="card" class="space-y-3 rounded-lg border border-amber-100 p-4 dark:border-slate-700">
                                        <Skeleton class="h-5 w-1/2 motion-reduce:animate-none" />
                                        <Skeleton class="h-4 w-3/4 motion-reduce:animate-none" />
                                        <Skeleton class="h-4 w-2/3 motion-reduce:animate-none" />
                                    </div>
                                </div>
                            </div>
                            <div v-else-if="isLoading" class="absolute inset-0 z-10 flex items-start justify-center rounded-xl bg-white/80 pt-6 dark:bg-slate-900/80" role="status">
                                <span class="inline-flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-sm text-gray-700 shadow-sm dark:bg-slate-800 dark:text-slate-200">
                                    <LoaderCircle class="h-4 w-4 animate-spin text-orange-500" aria-hidden="true" />
                                    Carregando registros de acesso...
                                </span>
                            </div>
                            <!-- Desktop: Table -->
                            <div v-if="hasLoadedLogs" class="hidden md:block overflow-x-auto rounded-xl border border-amber-100 dark:border-slate-700">
                                <table class="min-w-full divide-y divide-amber-100 dark:divide-slate-700 text-left text-sm">
                                    <thead class="bg-amber-50 dark:bg-slate-800/80">
                                        <tr>
                                            <th class="px-4 py-3 font-semibold text-gray-800 dark:text-slate-200">Usuário</th>
                                            <th class="px-4 py-3 font-semibold text-gray-800 dark:text-slate-200">IP</th>
                                            <th class="px-4 py-3 font-semibold text-gray-800 dark:text-slate-200">Status</th>
                                            <th class="px-4 py-3 font-semibold text-gray-800 dark:text-slate-200">Rota</th>
                                            <th class="px-4 py-3 font-semibold text-gray-800 dark:text-slate-200">Data/Hora</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-amber-100 dark:divide-slate-700 bg-white dark:bg-slate-900">
                                        <tr v-for="log in logs" :key="log.id" class="hover:bg-amber-50 dark:hover:bg-slate-800/50 transition">
                                            <td class="px-4 py-3">
                                                <div>
                                                    <p class="font-medium text-gray-800 dark:text-slate-100">{{ log.user_name }}</p>
                                                    <p class="text-xs text-gray-500 dark:text-slate-400"><SensitiveValue :value="log.user_email" /></p>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-slate-300"><SensitiveValue :value="log.ip_address" /></td>
                                            <td class="px-4 py-3">
                                                <span :class="['rounded-full px-2.5 py-1 text-xs font-semibold', getStatusColor(log.status)]">
                                                    {{ getStatusLabel(log.status) }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-slate-300">
                                                {{ log.endpoint ? `${log.method ?? ''} /${log.endpoint}` : '—' }}
                                            </td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-slate-300">{{ formatDate(log.attempted_at) }}</td>
                                        </tr>
                                        <tr v-if="!isLoading && logs.length === 0">
                                            <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-slate-400">
                                                {{ statusFilter === 'failed' ? 'Nenhuma falha de login encontrada.' : 'Nenhum log de acesso registrado.' }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Mobile: Cards -->
                            <div v-if="hasLoadedLogs" class="md:hidden space-y-3">
                                <div v-if="!isLoading && logs.length === 0" class="text-center py-6 text-sm text-gray-500 dark:text-slate-400">
                                    {{ statusFilter === 'failed' ? 'Nenhuma falha de login encontrada.' : 'Nenhum log de acesso registrado.' }}
                                </div>
                                <div v-for="log in logs" :key="log.id" class="rounded-lg border border-amber-100 dark:border-slate-700 bg-white dark:bg-slate-900 p-4">
                                    <div class="flex items-start justify-between gap-2 mb-3">
                                        <div>
                                            <p class="font-semibold text-gray-900 dark:text-slate-100">{{ log.user_name }}</p>
                                            <p class="text-xs text-gray-500 dark:text-slate-400"><SensitiveValue :value="log.user_email" /></p>
                                        </div>
                                        <span :class="['rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap', getStatusColor(log.status)]">
                                            {{ getStatusLabel(log.status) }}
                                        </span>
                                    </div>
                                    <div class="space-y-2 text-sm">
                                        <p v-if="log.endpoint" class="break-all text-gray-600 dark:text-slate-300">
                                            <span class="font-medium text-gray-700 dark:text-slate-200">Rota:</span> {{ log.method }} /{{ log.endpoint }}
                                        </p>
                                        <p class="text-gray-600 dark:text-slate-300">
                                            <span class="font-medium text-gray-700 dark:text-slate-200">IP:</span> <SensitiveValue :value="log.ip_address" />
                                        </p>
                                        <p class="text-gray-600 dark:text-slate-300">
                                            <span class="font-medium text-gray-700 dark:text-slate-200">Data/Hora:</span> {{ formatDate(log.attempted_at) }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <!-- Pagination -->
                            <div v-if="totalPages > 1" class="flex items-center justify-center gap-2 mt-6">
                                <button
                                    @click="goToPage(currentPage - 1)"
                                    :disabled="isLoading || currentPage === 1"
                                    class="rounded-lg border border-amber-200 px-3 py-2 text-sm font-medium text-amber-700 transition hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800 cursor-pointer disabled:cursor-not-allowed"
                                >
                                    Anterior
                                </button>
                                <div class="flex gap-1">
                                    <button class="cursor-pointer"
                                        v-for="page in totalPages"
                                        :key="page"
                                        :disabled="isLoading"
                                        @click="goToPage(page)"
                                        :class="[
                                            'rounded-lg px-3 py-2 text-sm font-medium transition',
                                            currentPage === page
                                                ? 'bg-gradient-to-r from-amber-400 to-orange-500 text-white'
                                                : 'border border-amber-200 text-amber-700 hover:bg-amber-50 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800',
                                        ]"
                                    >
                                        {{ page }}
                                    </button>
                                </div>
                                <button
                                    @click="goToPage(currentPage + 1)"
                                    :disabled="isLoading || currentPage === totalPages"
                                    class="rounded-lg border border-amber-200 px-3 py-2 text-sm font-medium text-amber-700 transition hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-600 dark:text-slate-300 dark:hover:bg-slate-800 cursor-pointer disabled:cursor-not-allowed"
                                >
                                    Próxima
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
            <Footer />
        </div>
    </div>
</template>

<style scoped>
@media (max-width: 639px) {
    .access-log-year :deep(.app-select-control) {
        padding-left: 0.375rem;
        padding-right: 1.5rem;
    }

    .access-log-year :deep(svg) {
        right: 0.25rem;
    }
}
</style>
