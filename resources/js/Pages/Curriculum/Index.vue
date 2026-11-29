<script setup>
import { ref, reactive, computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import PanelLayout from '../../Layouts/PanelLayout.vue';
import PageHeader from '../../Components/Ui/PageHeader.vue';
import SectionCard from '../../Components/Ui/SectionCard.vue';
import Modal from '../../Components/Ui/Modal.vue';
import FormField from '../../Components/Ui/FormField.vue';
import TextInput from '../../Components/Ui/TextInput.vue';
import SelectInput from '../../Components/Ui/SelectInput.vue';
import PrimaryButton from '../../Components/Ui/PrimaryButton.vue';
import SecondaryButton from '../../Components/Ui/SecondaryButton.vue';
import StatusBadge from '../../Components/Ui/StatusBadge.vue';
import EmptyState from '../../Components/Ui/EmptyState.vue';
import Icon from '../../Components/Icon.vue';

const props = defineProps({
    levels: { type: Array, default: () => [] },
    fieldsByLevel: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const isAdmin = computed(() => Boolean(page.props.auth?.is_admin));

// ─── وضعیت باز/بسته بودن نودهای درخت ───
const expanded = reactive({});
function toggle(key) {
    expanded[key] = !expanded[key];
}
function isExpanded(key) {
    return !!expanded[key];
}

// ─── مودال فرم ───
// type: level | grade | field | subject | chapter
// mode: create | edit
const modal = reactive({
    show: false,
    type: 'level',
    mode: 'create',
    parentId: null, // id موجودیت والد (مثلاً educational_level_id برای grade)
    item: null,     // موجودیت در حال ویرایش
});

function openCreate(type, parentId = null) {
    modal.type = type;
    modal.mode = 'create';
    modal.parentId = parentId;
    modal.item = null;
    resetForm();
    modal.show = true;
}

function openEdit(type, item) {
    modal.type = type;
    modal.mode = 'edit';
    modal.parentId = null;
    modal.item = item;
    fillFormFromItem(item);
    modal.show = true;
}

function closeModal() {
    modal.show = false;
}

// ─── فرم Inertia ───
const form = useForm({
    // common
    title: '',
    code: '',
    sort_order: 0,
    status: 'active',
    // level
    requires_field: false,
    // grade / field
    educational_level_id: '',
    // subject
    grade_id: '',
    field_id: '',
    // chapter
    subject_id: '',
    number: 1,
    description: '',
});

function resetForm() {
    form.reset();
    form.status = 'active';
    form.sort_order = 0;
    form.number = 1;
    form.requires_field = false;

    // پیش‌fill مقادیر وابسته به والد
    if (modal.type === 'grade' || modal.type === 'field') {
        form.educational_level_id = modal.parentId || '';
    } else if (modal.type === 'subject') {
        form.grade_id = modal.parentId || '';
    } else if (modal.type === 'chapter') {
        form.subject_id = modal.parentId || '';
    }
}

function fillFormFromItem(item) {
    form.reset();
    form.title = item.title || '';
    form.code = item.code || '';
    form.sort_order = item.sort_order || 0;
    form.status = item.status || 'active';

    if (modal.type === 'level') {
        form.requires_field = !!item.requires_field;
    } else if (modal.type === 'grade' || modal.type === 'field') {
        form.educational_level_id = item.educational_level_id || '';
    } else if (modal.type === 'subject') {
        form.grade_id = item.grade_id || '';
        form.field_id = item.field_id || '';
    } else if (modal.type === 'chapter') {
        form.subject_id = item.subject_id || '';
        form.number = item.number || 1;
        form.description = item.description || '';
    }
}

// ─── ارسال فرم ───
const routeNames = {
    level:   { store: 'panel.curriculum.levels.store',   update: 'panel.curriculum.levels.update',   destroy: 'panel.curriculum.levels.destroy' },
    grade:   { store: 'panel.curriculum.grades.store',   update: 'panel.curriculum.grades.update',   destroy: 'panel.curriculum.grades.destroy' },
    field:   { store: 'panel.curriculum.fields.store',   update: 'panel.curriculum.fields.update',   destroy: 'panel.curriculum.fields.destroy' },
    subject: { store: 'panel.curriculum.subjects.store', update: 'panel.curriculum.subjects.update', destroy: 'panel.curriculum.subjects.destroy' },
    chapter: { store: 'panel.curriculum.chapters.store', update: 'panel.curriculum.chapters.update', destroy: 'panel.curriculum.chapters.destroy' },
};

const routeParamKey = {
    level: 'level',
    grade: 'grade',
    field: 'field',
    subject: 'subject',
    chapter: 'chapter',
};

function submit() {
    const names = routeNames[modal.type];
    const paramKey = routeParamKey[modal.type];

    // فیلدهای غیرمرتبط را پاک می‌کنیم تا اعتبارسنجی سرور اضافی نشود
    const payload = { ...form };
    const allowed = submitFieldsFor(modal.type);
    Object.keys(payload).forEach((k) => {
        if (!allowed.includes(k)) delete payload[k];
    });

    if (modal.mode === 'create') {
        form.post(route(names.store, payload), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        form.put(route(names.update, { [paramKey]: modal.item.id }), {
            data: payload,
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
}

function submitFieldsFor(type) {
    switch (type) {
        case 'level':   return ['title', 'code', 'requires_field', 'sort_order', 'status'];
        case 'grade':   return ['educational_level_id', 'title', 'code', 'sort_order', 'status'];
        case 'field':   return ['educational_level_id', 'title', 'code', 'sort_order', 'status'];
        case 'subject': return ['grade_id', 'field_id', 'title', 'code', 'sort_order', 'status'];
        case 'chapter': return ['subject_id', 'title', 'number', 'description', 'status'];
        default: return [];
    }
}

function destroy(type, item) {
    if (!confirm(`حذف «${item.title}»؟ این عمل قابل بازگشت نیست.`)) return;
    const names = routeNames[type];
    const paramKey = routeParamKey[type];
    useForm().delete(route(names.destroy, { [paramKey]: item.id }), {
        preserveScroll: true,
    });
}

// ─── Helpers نمایش ───
const modalTitle = computed(() => {
    const labels = { level: 'مقطع', grade: 'پایه', field: 'رشته', subject: 'درس', chapter: 'فصل' };
    const verb = modal.mode === 'create' ? 'افزودن' : 'ویرایش';
    return `${verb} ${labels[modal.type]}`;
});

// فیلدهای قابل‌مشاهده در فرم بر اساس نوع موجودیت
const formFields = computed(() => modal.type);

// آیا پایه‌های این مقطع نیازمند رشته هستند؟
function levelRequiresField(level) {
    return !!level.requires_field;
}

// فیلدهای یک مقطع (از fieldsByLevel که کلید آن educational_level_id است)
function fieldsOf(level) {
    return props.fieldsByLevel[level.id] || [];
}
</script>

<template>
    <PanelLayout>
        <PageHeader title="ساختار آموزشی" subtitle="مدیریت مقطع، پایه، رشته، درس و فصل">
            <template #actions>
                <PrimaryButton v-if="isAdmin" icon="plus" @click="openCreate('level')">
                    افزودن مقطع
                </PrimaryButton>
            </template>
        </PageHeader>

        <div class="space-y-4">
            <EmptyState v-if="!levels.length" title="هنوز ساختار آموزشی تعریف نشده" description="برای شروع، اولین مقطع را اضافه کنید." />

            <SectionCard v-for="level in levels" :key="level.id" class="!p-0">
                <!-- هدر مقطع -->
                <div class="flex items-center justify-between gap-3 p-4 cursor-pointer select-none" @click="toggle(`level-${level.id}`)">
                    <div class="flex items-center gap-3">
                        <Icon :name="isExpanded(`level-${level.id}`) ? 'chevronDown' : 'chevronLeft'" class="text-slate-400" />
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-bold text-slate-800">{{ level.title }}</h3>
                                <StatusBadge :label="level.requires_field ? 'دارای رشته' : 'بدون رشته'" :tone="level.requires_field ? 'info' : 'neutral'" />
                                <StatusBadge :label="level.status === 'active' ? 'فعال' : 'بایگانی'" :tone="level.status === 'active' ? 'success' : 'neutral'" />
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">کد: {{ level.code }} · {{ level.grades?.length || 0 }} پایه · {{ level.fields?.length || 0 }} رشته</p>
                        </div>
                    </div>
                    <div v-if="isAdmin" class="flex items-center gap-2" @click.stop>
                        <SecondaryButton size="sm" @click="openCreate('grade', level.id)">+ پایه</SecondaryButton>
                        <SecondaryButton v-if="level.requires_field" size="sm" @click="openCreate('field', level.id)">+ رشته</SecondaryButton>
                        <button class="text-slate-400 hover:text-slate-700 p-1" @click="openEdit('level', level)" title="ویرایش مقطع">
                            <Icon name="edit" />
                        </button>
                        <button class="text-danger-400 hover:text-danger-600 p-1" @click="destroy('level', level)" title="حذف مقطع">
                            <Icon name="trash" />
                        </button>
                    </div>
                </div>

                <!-- بدنه مقطع -->
                <div v-if="isExpanded(`level-${level.id}`)" class="border-t border-slate-100 bg-slate-50/50">
                    <!-- رشته‌ها (اگر مقطع نیازمند رشته است) -->
                    <div v-if="levelRequiresField(level)" class="p-4 border-b border-slate-100">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-sm font-semibold text-slate-600">رشته‌ها</h4>
                        </div>
                        <div v-if="fieldsOf(level).length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                            <div v-for="field in fieldsOf(level)" :key="field.id" class="bg-white rounded-xl border border-slate-200 p-3 flex items-center justify-between">
                                <div>
                                    <div class="text-sm font-medium text-slate-700">{{ field.title }}</div>
                                    <div class="text-xs text-slate-400">{{ field.code }}</div>
                                </div>
                                <div v-if="isAdmin" class="flex gap-1" @click.stop>
                                    <button class="text-slate-400 hover:text-slate-700 p-1" @click="openEdit('field', field)"><Icon name="edit" /></button>
                                    <button class="text-danger-400 hover:text-danger-600 p-1" @click="destroy('field', field)"><Icon name="trash" /></button>
                                </div>
                            </div>
                        </div>
                        <EmptyState v-else title="رشته‌ای تعریف نشده" :compact="true">
                            <template #action>
                                <SecondaryButton v-if="isAdmin" size="sm" @click="openCreate('field', level.id)">افزودن رشته</SecondaryButton>
                            </template>
                        </EmptyState>
                    </div>

                    <!-- پایه‌ها -->
                    <div class="p-4">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="text-sm font-semibold text-slate-600">پایه‌ها</h4>
                        </div>
                        <EmptyState v-if="!level.grades?.length" title="پایه‌ای تعریف نشده" :compact="true">
                            <template #action>
                                <SecondaryButton v-if="isAdmin" size="sm" @click="openCreate('grade', level.id)">افزودن پایه</SecondaryButton>
                            </template>
                        </EmptyState>

                        <div v-else class="space-y-2">
                            <div v-for="grade in level.grades" :key="grade.id" class="bg-white rounded-xl border border-slate-200">
                                <!-- هدر پایه -->
                                <div class="flex items-center justify-between p-3 cursor-pointer select-none" @click="toggle(`grade-${grade.id}`)">
                                    <div class="flex items-center gap-2">
                                        <Icon :name="isExpanded(`grade-${grade.id}`) ? 'chevronDown' : 'chevronLeft'" class="text-slate-400" />
                                        <div>
                                            <span class="text-sm font-medium text-slate-700">{{ grade.title }}</span>
                                            <span class="text-xs text-slate-400 mr-2">{{ grade.code }}</span>
                                        </div>
                                        <StatusBadge :label="`${grade.subjects?.length || 0} درس`" tone="neutral" />
                                    </div>
                                    <div v-if="isAdmin" class="flex items-center gap-1" @click.stop>
                                        <SecondaryButton size="sm" @click="openCreate('subject', grade.id)">+ درس</SecondaryButton>
                                        <button class="text-slate-400 hover:text-slate-700 p-1" @click="openEdit('grade', grade)"><Icon name="edit" /></button>
                                        <button class="text-danger-400 hover:text-danger-600 p-1" @click="destroy('grade', grade)"><Icon name="trash" /></button>
                                    </div>
                                </div>

                                <!-- درس‌های پایه -->
                                <div v-if="isExpanded(`grade-${grade.id}`)" class="border-t border-slate-100 p-3 bg-slate-50/40">
                                    <EmptyState v-if="!grade.subjects?.length" title="درسی تعریف نشده" :compact="true" />
                                    <div v-else class="space-y-2">
                                        <div v-for="subject in grade.subjects" :key="subject.id" class="bg-white rounded-lg border border-slate-200">
                                            <div class="flex items-center justify-between p-2.5 cursor-pointer select-none" @click="toggle(`subject-${subject.id}`)">
                                                <div class="flex items-center gap-2">
                                                    <Icon :name="isExpanded(`subject-${subject.id}`) ? 'chevronDown' : 'chevronLeft'" class="text-slate-400" />
                                                    <div>
                                                        <span class="text-sm font-medium text-slate-700">{{ subject.title }}</span>
                                                        <span class="text-xs text-slate-400 mr-2">{{ subject.code }}</span>
                                                        <StatusBadge v-if="subject.field_id" label="دارای رشته" tone="info" />
                                                    </div>
                                                    <StatusBadge :label="`${subject.chapters?.length || 0} فصل`" tone="neutral" />
                                                </div>
                                                <div v-if="isAdmin" class="flex items-center gap-1" @click.stop>
                                                    <SecondaryButton size="sm" @click="openCreate('chapter', subject.id)">+ فصل</SecondaryButton>
                                                    <button class="text-slate-400 hover:text-slate-700 p-1" @click="openEdit('subject', subject)"><Icon name="edit" /></button>
                                                    <button class="text-danger-400 hover:text-danger-600 p-1" @click="destroy('subject', subject)"><Icon name="trash" /></button>
                                                </div>
                                            </div>

                                            <!-- فصل‌های درس -->
                                            <div v-if="isExpanded(`subject-${subject.id}`)" class="border-t border-slate-100 p-2.5 bg-slate-50/40">
                                                <EmptyState v-if="!subject.chapters?.length" title="فصلی تعریف نشده" :compact="true" />
                                                <ul v-else class="space-y-1">
                                                    <li v-for="chapter in subject.chapters" :key="chapter.id" class="flex items-center justify-between bg-white rounded-md border border-slate-200 px-3 py-2">
                                                        <div class="flex items-center gap-2">
                                                            <span class="text-xs font-bold text-slate-400 w-6">{{ chapter.number }}</span>
                                                            <span class="text-sm text-slate-700">{{ chapter.title }}</span>
                                                        </div>
                                                        <div v-if="isAdmin" class="flex gap-1" @click.stop>
                                                            <button class="text-slate-400 hover:text-slate-700 p-1" @click="openEdit('chapter', chapter)"><Icon name="edit" /></button>
                                                            <button class="text-danger-400 hover:text-danger-600 p-1" @click="destroy('chapter', chapter)"><Icon name="trash" /></button>
                                                        </div>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </SectionCard>
        </div>

        <!-- ─── مودال فرم ─── -->
        <Modal :show="modal.show" :title="modalTitle" @close="closeModal">
            <form @submit.prevent="submit" class="space-y-4">
                <!-- فیلدهای مشترک -->
                <FormField label="عنوان" required :error="form.errors.title">
                    <TextInput :id="$slot.uid" v-model="form.title" :invalid="!!form.errors.title" placeholder="مثلاً ریاضی" />
                </FormField>

                <FormField label="کد (لاتین)" required :error="form.errors.code" hint="حروف کوچک، عدد و زیرخط">
                    <TextInput v-model="form.code" :invalid="!!form.errors.code" placeholder="math" dir="ltr" />
                </FormField>

                <!-- فیلد مخصوص مقطع: requires_field -->
                <FormField v-if="modal.type === 'level'" label="نیازمند رشته" description="برای مقاطع متوسطه دوم و هنرستان فعال کنید">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" v-model="form.requires_field" class="rounded" />
                        <span class="text-sm text-slate-600">این مقطع دارای رشته تحصیلی است</span>
                    </label>
                </FormField>

                <!-- فیلد مخصوص grade/field: educational_level_id (در حالت create والد تضمین‌شده) -->
                <FormField v-if="(modal.type === 'grade' || modal.type === 'field') && modal.mode === 'edit'" label="مقطع" required :error="form.errors.educational_level_id">
                    <SelectInput v-model="form.educational_level_id" :invalid="!!form.errors.educational_level_id" placeholder="انتخاب مقطع">
                        <option v-for="lvl in levels" :key="lvl.id" :value="lvl.id">{{ lvl.title }}</option>
                    </SelectInput>
                </FormField>

                <!-- فیلد مخصوص subject: grade_id و field_id -->
                <FormField v-if="modal.type === 'subject' && modal.mode === 'edit'" label="پایه" required :error="form.errors.grade_id">
                    <SelectInput v-model="form.grade_id" :invalid="!!form.errors.grade_id" placeholder="انتخاب پایه">
                        <option v-for="lvl in levels" :key="lvl.id" :value="lvl.id" disabled>{{ lvl.title }}</option>
                        <template v-for="lvl in levels" :key="lvl.id">
                            <option v-for="g in lvl.grades" :key="g.id" :value="g.id">— {{ g.title }}</option>
                        </template>
                    </SelectInput>
                </FormField>

                <FormField v-if="modal.type === 'subject'" label="رشته" :error="form.errors.field_id" description="اگر پایه به مقطع دارای رشته تعلق دارد، انتخاب رشته الزامی است">
                    <SelectInput v-model="form.field_id" :invalid="!!form.errors.field_id" placeholder="بدون رشته">
                        <option value="">— بدون رشته —</option>
                        <template v-for="lvl in levels" :key="lvl.id">
                            <optgroup v-if="lvl.requires_field" :label="lvl.title">
                                <option v-for="f in fieldsOf(lvl)" :key="f.id" :value="f.id">{{ f.title }}</option>
                            </optgroup>
                        </template>
                    </SelectInput>
                </FormField>

                <!-- فیلد مخصوص chapter: number + description -->
                <FormField v-if="modal.type === 'chapter'" label="شماره فصل" required :error="form.errors.number">
                    <TextInput v-model="form.number" type="number" :invalid="!!form.errors.number" dir="ltr" />
                </FormField>

                <FormField v-if="modal.type === 'chapter'" label="توضیحات" :error="form.errors.description">
                    <textarea v-model="form.description" rows="3" class="clay-input block w-full px-4 py-2.5 text-sm" placeholder="توضیح اختیاری فصل"></textarea>
                </FormField>

                <!-- فیلدهای پایانی مشترک -->
                <div class="grid grid-cols-2 gap-3">
                    <FormField label="ترتیب" :error="form.errors.sort_order">
                        <TextInput v-model="form.sort_order" type="number" dir="ltr" />
                    </FormField>
                    <FormField label="وضعیت" :error="form.errors.status">
                        <SelectInput v-model="form.status">
                            <option value="active">فعال</option>
                            <option value="archived">بایگانی</option>
                        </SelectInput>
                    </FormField>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <SecondaryButton type="button" @click="closeModal">انصراف</SecondaryButton>
                    <PrimaryButton :loading="form.processing" icon="check">
                        {{ modal.mode === 'create' ? 'ثبت' : 'ذخیره تغییرات' }}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>
    </PanelLayout>
</template>
