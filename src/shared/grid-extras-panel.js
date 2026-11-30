import { __ } from '@wordpress/i18n';
import { RawHTML } from '@wordpress/element';
import { PanelBody, ToggleControl, RangeControl, SelectControl, TextControl } from '@wordpress/components';

/**
 * Pagination (numbers / load more / infinite scroll) and search settings shared
 * by the Portfolio and Image Gallery blocks (DOTREX-16).
 *
 * PRO only. The Free version shows a locked PRO notice, no selectable option.
 */
export default function GridExtrasPanel( { attributes, setAttributes } ) {
    const blockData = typeof powerfolioBlockData !== 'undefined' ? powerfolioBlockData : {};
    const isProVersion = !! blockData.isProVersion;

    if ( ! isProVersion ) {
        return (
            <PanelBody title={ __( 'Pagination & Search', 'portfolio-elementor' ) } initialOpen={ false }>
                <RawHTML>{ blockData.paginationProNotice || blockData.upgradeMessage || '' }</RawHTML>
            </PanelBody>
        );
    }

    const typeOptions = blockData.paginationTypeOptions || {};
    const paginationTypeOptions = Object.entries( typeOptions ).map( ( [ value, label ] ) => ( {
        value,
        label,
    } ) );

    const paginationType = typeOptions[ attributes.pagination_type ] ? attributes.pagination_type : 'load_more';
    const usesLoadMoreButton = 'load_more' === paginationType || 'infinite' === paginationType;

    return (
        <PanelBody title={ __( 'Pagination & Search', 'portfolio-elementor' ) } initialOpen={ false }>
            <ToggleControl
                label={ __( 'Enable Pagination?', 'portfolio-elementor' ) }
                checked={ !! attributes.pagination }
                onChange={ ( pagination ) => setAttributes( { pagination } ) }
            />

            { attributes.pagination && (
                <>
                    <SelectControl
                        label={ __( 'Pagination type', 'portfolio-elementor' ) }
                        value={ paginationType }
                        options={ paginationTypeOptions }
                        onChange={ ( pagination_type ) => setAttributes( { pagination_type } ) }
                    />
                    <RangeControl
                        label={ __( 'Items per page', 'portfolio-elementor' ) }
                        value={ attributes.pagination_postsperpage }
                        onChange={ ( pagination_postsperpage ) => setAttributes( { pagination_postsperpage } ) }
                        min={ 1 }
                        max={ 100 }
                    />
                    { usesLoadMoreButton && (
                        <TextControl
                            label={ __( 'Load more: button text', 'portfolio-elementor' ) }
                            value={ attributes.load_more_text }
                            onChange={ ( load_more_text ) => setAttributes( { load_more_text } ) }
                        />
                    ) }
                </>
            ) }

            <ToggleControl
                label={ __( 'Show search box?', 'portfolio-elementor' ) }
                checked={ !! attributes.showsearch }
                onChange={ ( showsearch ) => setAttributes( { showsearch } ) }
            />
            { attributes.showsearch && (
                <TextControl
                    label={ __( 'Search: placeholder', 'portfolio-elementor' ) }
                    value={ attributes.search_placeholder }
                    onChange={ ( search_placeholder ) => setAttributes( { search_placeholder } ) }
                />
            ) }
        </PanelBody>
    );
}
