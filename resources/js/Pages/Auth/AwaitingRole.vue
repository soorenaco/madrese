<script setup>
import { router } from '@inertiajs/vue3';
import Icon from '../../Components/Icon.vue';

defineProps({
    supportContact: {
        type: String,
        default: '',
    },
});

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-10 bg-gradient-to-br from-violet-50 via-white to-amber-50">
        <div class="w-full max-w-md">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-amber-100 text-amber-700 text-2xl shadow-lg mb-4">
                    <Icon name="clock" :size="28" />
                </div>
                <h1 class="text-2xl font-extrabold text-violet-950">حساب شما هنوز نقشی ندارد</h1>
                <p class="text-sm text-slate-500 mt-1">سامانه هوشمند آموزشی</p>
            </div>

            <div class="bg-white/90 rounded-3xl shadow-xl shadow-violet-100 border border-violet-100 p-6 sm:p-8 space-y-4">
                <p class="text-sm leading-7 text-slate-700">
                    ورود شما با موفقیت انجام شد، اما هنوز هیچ نقشی (معلم، دانش‌آموز، والد،
                    مدیر مدرسه و …) به حساب شما اختصاص داده نشده است.
                </p>
                <p class="text-sm leading-7 text-slate-700">
                    مدیر مدرسه‌ی شما باید از پنل «کاربران»، عضویت و نقش مناسب را به شماره‌ی
                    موبایل شما اعطا کند. پس از آن، با ورود دوباره، پنل اختصاصی خودتان را
                    خواهید دید.
                </p>

                <div v-if="supportContact" class="rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm px-3 py-2">
                    برای تسریع، با پشتیبانی تماس بگیرید:
                    <span class="font-mono font-semibold" dir="ltr">{{ supportContact }}</span>
                </div>

                <div class="pt-2">
                    <button type="button" @click="logout"
                            class="w-full rounded-xl bg-violet-700 hover:bg-violet-800 text-white font-bold py-3.5 transition">
                        خروج از حساب
                    </button>
                    <p class="text-center text-xs text-slate-400 mt-3">
                        پس از تخصیص نقش توسط مدیر، دوباره وارد شوید.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>