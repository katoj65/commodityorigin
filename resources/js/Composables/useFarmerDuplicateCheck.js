import { onBeforeUnmount, ref, watch } from 'vue';
import axios from 'axios';
import { ElMessageBox } from 'element-plus';

const debounceMs = 350;

export function useFarmerDuplicateCheck(form) {
    const duplicateCandidates = ref([]);
    const duplicateCheckError = ref('');
    const checkingDuplicates = ref(false);

    let debounceTimer = null;
    let requestToken = 0;

    function criteriaFromForm() {
        const email = String(form.email ?? '').trim();
        const phone = String(form.tel ?? '').trim();
        const nationalId = String(form.national_id ?? '').trim();

        return {
            first_name: String(form.first_name ?? '').trim(),
            last_name: String(form.last_name ?? '').trim(),
            district: String(form.district ?? '').trim(),
            tel: phone.replace(/\D/g, '').length >= 7 ? phone : '',
            email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? email : '',
            national_id: nationalId.length >= 4 ? nationalId : '',
        };
    }

    function hasSearchableCriteria(criteria) {
        return Boolean(
            criteria.national_id
            || criteria.email
            || criteria.tel
            || (criteria.first_name && criteria.last_name && criteria.district)
        );
    }

    async function checkDuplicates() {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }

        const criteria = criteriaFromForm();
        if (!hasSearchableCriteria(criteria)) {
            duplicateCandidates.value = [];
            duplicateCheckError.value = '';
            checkingDuplicates.value = false;
            return [];
        }

        const token = ++requestToken;
        checkingDuplicates.value = true;
        duplicateCheckError.value = '';

        try {
            const { data } = await axios.post(route('farmer.duplicate-check'), criteria);
            if (token !== requestToken) return duplicateCandidates.value;

            duplicateCandidates.value = data.duplicates ?? [];
            return duplicateCandidates.value;
        } catch {
            if (token === requestToken) {
                duplicateCandidates.value = [];
                duplicateCheckError.value = 'Possible matches could not be checked. You can still continue; unique farmer references and national IDs are enforced when saving.';
            }

            return [];
        } finally {
            if (token === requestToken) checkingDuplicates.value = false;
        }
    }

    function scheduleDuplicateCheck() {
        if (debounceTimer) clearTimeout(debounceTimer);
        requestToken++;
        duplicateCandidates.value = [];
        checkingDuplicates.value = false;

        const criteria = criteriaFromForm();
        if (!hasSearchableCriteria(criteria)) {
            duplicateCheckError.value = '';
            return;
        }

        debounceTimer = setTimeout(() => {
            void checkDuplicates();
        }, debounceMs);
    }

    watch(
        () => [form.first_name, form.last_name, form.district, form.tel, form.email, form.national_id],
        scheduleDuplicateCheck,
    );

    async function confirmRegistration() {
        const matches = await checkDuplicates();
        if (!matches.length) return true;

        const matchSummary = matches
            .map((farmer) => `${farmer.full_name} (${farmer.farmer_number})`)
            .join(', ');

        try {
            await ElMessageBox.confirm(
                `Possible existing farmer records were found: ${matchSummary}. Review the matches before continuing.`,
                'Possible duplicate farmer',
                {
                    confirmButtonText: 'Register anyway',
                    cancelButtonText: 'Review matches',
                    distinguishCancelAndClose: true,
                    type: 'warning',
                },
            );

            return true;
        } catch {
            return false;
        }
    }

    onBeforeUnmount(() => {
        if (debounceTimer) clearTimeout(debounceTimer);
        requestToken++;
    });

    return {
        duplicateCandidates,
        duplicateCheckError,
        checkingDuplicates,
        confirmRegistration,
    };
}
