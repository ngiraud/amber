---
paths:
  - 'resources/js/**'
  - 'resources/css/**'
  - 'lang/**'
---

# Frontend

## Where things go
`pages/<domain>/` holds one component per Inertia page, `components/` the shared ones, `composables/` the reusable logic, and `types/` the shape of API Resources. Update the type in the same change as its Resource.

`components/ui/` comes from shadcn-vue. Look there before writing a component, and add a missing one with `npx shadcn-vue@latest add <name>`. Do not put business logic in it.

## Every text is translated, in every language
Use `t('app.…')` in Vue and `__('app.…')` in PHP. Add the key to `lang/en`, `lang/fr` **and** `lang/de` in the same change: a test compares them. Only `app.php` is available in the front.

## Routes come from Wayfinder
Import from `@/routes/…` or `@/actions/…`, never write a URL by hand. These folders are generated and not committed.

## Dates go through `useDateFormat()`
It applies the user's timezone and format. Do not call `toLocaleString()` nor format a date by hand.

## Forms
Use Inertia's `<Form>` with `InputField`, which shows the label and the error. Creation and edition open in a `Sheet`, a destructive action asks through `ConfirmDialog`.

## The app stays open all day
Clean up every interval, listener and native event on unmount. Keep the content of sheets and dialogs unmounted until first use when a list repeats them.
