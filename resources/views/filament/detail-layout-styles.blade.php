@once
<style>
    .detail-layout {
        display: grid;
        gap: 1rem;
        font-size: 0.875rem;
    }

    .detail-layout__pair {
        display: grid;
        gap: 1rem;
        align-items: start;
    }

    .detail-layout__summary {
        display: grid;
        gap: 0.75rem;
        padding: 1rem;
        border: 1px solid var(--gray-200);
        border-radius: 0.75rem;
        background: var(--gray-50);
    }

    .detail-layout dl > div {
        min-width: 0;
    }

    .detail-layout dt {
        color: var(--gray-500);
        font-size: 0.75rem;
        font-weight: 500;
    }

    .detail-layout dd {
        margin-top: 0.25rem;
        overflow-wrap: anywhere;
    }

    .detail-layout__summary dd {
        font-size: 1.125rem;
        font-weight: 600;
    }

    .detail-layout dl:not(.detail-layout__summary):not(.detail-layout__refund),
    .detail-layout__refund {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }

    .detail-layout__wide {
        grid-column: 1 / -1;
    }

    .detail-layout__badges {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .detail-layout__row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .detail-layout__separated {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--gray-200);
    }

    .detail-layout__compact-top {
        margin-top: 0.5rem;
    }

    .detail-layout__list-entry + .detail-layout__list-entry {
        margin-top: 0.75rem;
        padding-top: 0.75rem;
        border-top: 1px solid var(--gray-200);
    }

    .detail-layout__item {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.875rem 0;
    }

    .detail-layout__item + .detail-layout__item,
    .detail-layout__refund + .detail-layout__refund {
        border-top: 1px solid var(--gray-200);
    }

    .detail-layout__item:first-child,
    .detail-layout__refund:first-child {
        padding-top: 0;
    }

    .detail-layout__item:last-child,
    .detail-layout__refund:last-child {
        padding-bottom: 0;
    }

    .detail-layout__item-title {
        font-weight: 600;
    }

    .detail-layout__item-meta {
        margin-top: 0.25rem;
        color: var(--gray-500);
        font-size: 0.75rem;
        line-height: 1.5;
    }

    .detail-layout__payments {
        display: grid;
        gap: 0.75rem;
    }

    .detail-layout__payment {
        padding: 1rem;
        border: 1px solid var(--gray-200);
        border-radius: 0.75rem;
    }

    .detail-layout__payment-refunds {
        margin-top: 1rem;
        padding-top: 0.875rem;
        border-top: 1px solid var(--gray-200);
    }

    .detail-layout__refund-heading {
        margin-bottom: 0.5rem;
        font-weight: 600;
    }

    .detail-layout__refund {
        padding: 0.75rem 0;
    }

    .detail-layout__empty {
        color: var(--gray-500);
    }

    .dark .detail-layout__summary {
        border-color: var(--gray-700);
        background: var(--gray-900);
    }

    .dark .detail-layout__payment,
    .dark .detail-layout__separated,
    .dark .detail-layout__list-entry + .detail-layout__list-entry,
    .dark .detail-layout__payment-refunds,
    .dark .detail-layout__item + .detail-layout__item,
    .dark .detail-layout__refund + .detail-layout__refund {
        border-color: var(--gray-700);
    }

    @media (min-width: 640px) {
        .detail-layout__pair {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .detail-layout__summary {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .detail-layout__refund {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
</style>
@endonce
