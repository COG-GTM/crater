import Vue, { VNode } from 'vue';

declare class BaseMultiselect extends Vue {
    modelValue?: unknown;
    value?: unknown;
    mode: 'single' | 'multiple' | 'tags';
    options?: unknown[];
    searchable?: boolean;
    valueProp?: string;
    trackBy?: string;
    label?: string;
    placeholder?: string | null;
    multipleLabel?: (value: unknown[]) => string;
    disabled?: boolean;
    max?: number;
    limit?: number;
    loading?: boolean;
    id?: string;
    caret?: boolean;
    maxHeight?: string | number;
    noOptionsText?: string;
    noResultsText?: string;
    canDeselect?: boolean;
    canClear?: boolean;
    clearOnSearch?: boolean;
    clearOnSelect?: boolean;
    delay?: number;
    filterResults?: boolean;
    minChars?: number;
    resolveOnLoad?: boolean;
    appendNewTag?: boolean;
    createTag?: boolean;
    addTagOn?: string[];
    hideSelected?: boolean;
    showOptions?: boolean;
    object?: boolean;
    required?: boolean;
    openDirection?: 'top' | 'bottom';
    nativeSupport?: boolean;
    classes?: object;
    strict?: boolean;
    closeOnSelect?: boolean;
    autocomplete?: string;
    groups: boolean;
    groupLabel: string;
    groupOptions: string;
    groupHideEmpty: boolean;
    groupSelect: boolean;
    inputType: string;

    $emit(eventName: 'change', e: { originalEvent: Event, value: unknown }): this;
    $emit(eventName: 'select', e: { originalEvent: Event, value: unknown, option: unknown }): this;
    $emit(eventName: 'deselect', e: { originalEvent: Event, value: unknown, option: unknown }): this;
    $emit(eventName: 'remove', e: { originalEvent: Event, value: unknown, option: unknown }): this;
    $emit(eventName: 'search-change', e: { originalEvent: Event, query: string }): this;
    $emit(eventName: 'tag', e: { originalEvent: Event, query: string }): this;
    $emit(eventName: 'paste', e: { originalEvent: Event }): this;
    $emit(eventName: 'open'): this;
    $emit(eventName: 'close'): this;
    $emit(eventName: 'clear'): this;

    $slots: {
        placeholder: VNode[];
        afterlist: VNode[];
        beforelist: VNode[];
        list: VNode[];
        multiplelabel: VNode[];
        singlelabel: VNode[];
        option: VNode[];
        groupLabel: VNode[];
        tag: VNode[];
    };
}

export default BaseMultiselect;
