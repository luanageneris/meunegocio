<script setup lang="ts">
import AppInlineNotice from '@/components/AppInlineNotice.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { logout } from '@/routes';
import { Form, Head } from '@inertiajs/vue3';

defineProps<{
    status?: string;
}>();

const verificationNotificationUrl = '/email/verification-notification';
</script>

<template>
    <AuthLayout
        title="Verify email"
        description="Please verify your email address by clicking on the link we just emailed to you."
    >
        <Head title="Email verification" />

        <AppInlineNotice
            v-if="status === 'verification-link-sent'"
            class="mb-4"
            message="Um novo link de verificação foi enviado para o e-mail informado no cadastro."
            :dismissible="false"
        />

        <Form
            :action="verificationNotificationUrl"
            method="post"
            class="space-y-6 text-center"
            v-slot="{ processing }"
        >
            <Button :disabled="processing" variant="secondary">
                <Spinner v-if="processing" />
                Resend verification email
            </Button>

            <TextLink
                :href="logout()"
                as="button"
                class="mx-auto block text-sm"
            >
                Log out
            </TextLink>
        </Form>
    </AuthLayout>
</template>
