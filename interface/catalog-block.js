/* Readable native editor source; uses WordPress-provided packages. */
(function (wp) {
    'use strict';
    const h = wp.element.createElement, { __ } = wp.i18n;
    const icon=name=>h('i',{className:name+' icon','aria-hidden':true});
    const { InspectorControls, useBlockProps } = wp.blockEditor;
    const { PanelBody, SelectControl, TextControl, RangeControl, ToggleControl, Spinner } = wp.components;
    const SSR = wp.serverSideRender.default || wp.serverSideRender;
    function Edit({ attributes: a, setAttributes }) {
        const change = (key, value) => setAttributes({ [key]: value });
        const text = (key, label, help) => h(TextControl, { label, help, value: a[key], onChange: v => change(key, v) });
        const toggle = (key, label) => h(ToggleControl, { label, checked: !!a[key], onChange: v => change(key, Number(v)) });
        return h('div', useBlockProps({ className: 'vwpm-catalog-editor' }),
            h(wp.components.ButtonGroup,{className:'vwpm-editor-presets','aria-label':__('Catalog page presets','paid-membership')},
                h(wp.components.Button,{variant:'secondary',icon:icon('th'),onClick:()=>setAttributes({layout:'grid',perpage:6,perrow:3,select_layout:1})},__('Mixed content library','paid-membership')),
                h(wp.components.Button,{variant:'secondary',icon:icon('users'),onClick:()=>setAttributes({layout:'feed',perpage:6,perrow:1,select_layout:0})},__('Creator feed','paid-membership')),
                h(wp.components.Button,{variant:'secondary',icon:icon('images'),onClick:()=>setAttributes({layout:'justified',perpage:12,perrow:0,select_layout:1})},__('Visual gallery','paid-membership'))),
            h(InspectorControls, null,
                h(PanelBody, { title: __('Catalog presentation', 'paid-membership') },
                    h(SelectControl, { label: __('Layout', 'paid-membership'), value: a.layout, options: [
                        { label: __('Site default', 'paid-membership'), value: '' }, { label: __('Styled tiles', 'paid-membership'), value: 'legacy' }, { label: __('Cards', 'paid-membership'), value: 'grid' }, { label: __('List', 'paid-membership'), value: 'list' }, { label: __('Creator feed', 'paid-membership'), value: 'feed' }, { label: __('Justified', 'paid-membership'), value: 'justified' }
                    ], onChange: v => change('layout', v) }),
                    h(RangeControl, { label: __('Items per page', 'paid-membership'), value: a.perpage, min: 1, max: 100, onChange: v => change('perpage', v) }),
                    h(RangeControl, { label: __('Columns (zero uses site default)', 'paid-membership'), value: a.perrow, min: 0, max: 12, onChange: v => change('perrow', v) }),
                    toggle('select_layout', __('Show layout selector', 'paid-membership'))),
                h(PanelBody, { title: __('Content filters', 'paid-membership'), initialOpen: false },
                    h(SelectControl, { label: __('Content type', 'paid-membership'), value: a.type, options: window.vwpmCatalogBlock.types, onChange: v => change('type', v) }),
                    text('author_id', __('Creator user ID', 'paid-membership'), __('Leave empty to include all eligible creators.', 'paid-membership')),
                    h(window.vwpmEditorSearchV1.Category,{value:a.category_id,onChange:v=>change('category_id',v)}), text('tags', __('Tag slugs', 'paid-membership')), text('name', __('Title search', 'paid-membership')),
                    h(SelectControl, { label: __('Order', 'paid-membership'), value: a.order_by, options: [{ label: __('Newest first', 'paid-membership'), value: '' }, { label: __('Random', 'paid-membership'), value: 'rand' }, { label: __('Highest rating', 'paid-membership'), value: 'rateStarReview_rating' }], onChange: v => change('order_by', v) })),
                h(PanelBody, { title: __('Visitor controls', 'paid-membership'), initialOpen: false }, toggle('select_type', __('Content type filter', 'paid-membership')), toggle('select_access', __('Access filter', 'paid-membership')), toggle('select_category', __('Category filter', 'paid-membership')), toggle('select_order', __('Order filter', 'paid-membership')), toggle('select_name', __('Title search field', 'paid-membership')), toggle('select_tags', __('Tags search field', 'paid-membership')))),
            h('strong', null, __('Fans paysite catalog', 'paid-membership')),
            h('p', null, __('Discover published content from one or many creators. Preview uses your current access; open the page to try filters and check a separate fan account.', 'paid-membership')),
            h('details',null,h('summary',null,__('About these page presets', 'paid-membership')),h('p',null,__('Presets change presentation and control visibility. Creator, category and access selections are retained; check the page as a separate fan before publishing.', 'paid-membership'))),
            h('div', { className: 'vwpm-catalog-block-preview', inert: '' }, h(SSR, { block: 'videowhisper/content-catalog', attributes: Object.fromEntries(Object.entries(a).filter(([k]) => Object.hasOwn(window.vwpmCatalogBlock.attributes, k))), httpMethod: 'POST', LoadingResponsePlaceholder: () => h(Spinner), ErrorResponsePlaceholder: () => h('p', { role: 'status' }, __('Preview unavailable. Settings are retained; open the page to check the catalog.', 'paid-membership')) })));
    }
    wp.blocks.registerBlockType('videowhisper/content-catalog', { apiVersion: 3, title: __('Fans paysite catalog', 'paid-membership'), description: __('A searchable creator-content catalog using existing access rules.', 'paid-membership'), category: 'widgets', icon: 'screenoptions', attributes: window.vwpmCatalogBlock.attributes, edit: Edit, save: () => null });
})(window.wp);
