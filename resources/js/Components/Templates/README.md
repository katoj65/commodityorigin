# Reusable interface templates

## List and editor dialog

Use `ManagerDialog.vue` for CRUD dialogs where the record list and edit form should be shown as separate views. The component keeps the dialog shell, compact list toolbar, form heading and return-to-list action consistent. Provide the actual table and form through slots.

```vue
<ManagerDialog
    v-model="dialogOpen"
    v-model:view="editorVisible"
    title="Manage reference values"
    list-description="Existing values remain attached to saved records."
    add-label="Add value"
    :form-title="editing ? 'Edit value' : 'Add value'"
    form-description="Update the fields used by this reference list."
    @add="startCreate"
>
    <template #list>
        <!-- Table, empty state, and row actions -->
    </template>
    <template #form>
        <!-- Form fields and submit action -->
    </template>
</ManagerDialog>
```

The `view` value is `false` for the list and `true` for the editor, or it can be a string such as `list`/`form`. The list and editor slots are mutually exclusive. Keep validation, save/delete behavior, authorization and domain-specific content in the owning page or feature component.
