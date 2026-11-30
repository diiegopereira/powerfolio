import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import './editor.scss';
import GridExtrasPanel from '../shared/grid-extras-panel';

// Additional Imports
import ServerSideRender from '@wordpress/server-side-render';
import { SelectControl, Button, PanelBody, FormTokenField, ToggleControl, RangeControl, TextControl, ColorPicker, BaseControl, TextareaControl } from '@wordpress/components';
import { MediaUpload, MediaUploadCheck, URLInput } from '@wordpress/block-editor';
import { useState, useEffect, RawHTML } from '@wordpress/element'; 
import { useInstanceId } from "@wordpress/compose";
import { withSelect, useSelect  } from '@wordpress/data';
import { compose } from '@wordpress/compose';

export default function Edit( { attributes, setAttributes  } ) {
    
    const blockProps = useBlockProps();

    // ===== Is PRO version?
    const { isProVersion } = powerfolioBlockData;

    // ====== Columns
    const columnOptionsArray = Object.entries(powerfolioBlockData.columnOptions).map(([value, label]) => ({
        value,
        label,
    }));

    // ====== Columns Mobile
    const columnMobileOptionsArray = Object.entries(powerfolioBlockData.columnMobileOptions).map(([value, label]) => ({
        value,
        label,
    }));

    // ======= Hover
    const entranceOptionsArray = Object.entries(powerfolioBlockData.entranceOptions || { none: 'None' }).map(([value, label]) => ({
        value,
        label,
    }));

    const hoverOptionsArray = Object.entries(powerfolioBlockData.hoverOptions).map(([value, label]) => ({
        value,
        label,
    }));       

    // ======= Style
    const [selectedStyle, setSelectedStyle] = useState(attributes.style);

    const styleOptionsArray = Object.entries(powerfolioBlockData.styleOptions).map(([value, label]) => ({
        value,
        label,
    }));   

    // ======= Link to
    const linkToOptionsArray = Object.entries(powerfolioBlockData.linkToOptions).map(([value, label]) => ({
        value,
        label,
    }));    

    // ======= Image Gallery
    const ImageWithUrlInput = ({ imageId, imageCustomUrls, setAttributes }) => {
        const [isOpen, setIsOpen] = useState(false);
        const image = useSelect((select) => select('core').getMedia(imageId), [imageId]);
    
        if (!image) {
            return <div>Loading...</div>;
        }
    
        return (
            <PanelBody
                key={imageId}
                title={`Image ${imageId}`}
                isOpen={isOpen}
                onToggle={() => setIsOpen(!isOpen)}
            >
                <img src={image.source_url} alt={image.alt_text} style={{ width: '100%', height: 'auto' }} />
                <CustomUrlInput
                    imageId={imageId}
                    imageCustomUrls={imageCustomUrls}
                    setAttributes={setAttributes}
                />
            </PanelBody>
        );
    };
        

    // ======= Image Gallery: URLs
    const [activePanel, setActivePanel] = useState();

    const CustomUrlInput = ({ imageId, imageCustomUrls, setAttributes }) => {
        const [url, setUrl] = useState(imageCustomUrls[imageId] || '');
    
        useEffect(() => {
            const newImageCustomUrls = {
                ...imageCustomUrls,
                [imageId]: url,
            };
            setAttributes({ imageCustomUrls: newImageCustomUrls });
        }, [url]);
    
        return (
            <label>
                {__('Custom URL:', 'portfolio-elementor')}
                <URLInput value={url} onChange={(newUrl) => setUrl(newUrl)} />
            </label>
        );
    };
    
    

    return (
        <div {...blockProps}>
            <InspectorControls>   
                
                <PanelBody title="Image Gallery Settings">

                    {/* Images source (Instagram is PRO) */}
                    {isProVersion ? (
                        <>
                        <SelectControl
                            label={__('Images source', 'portfolio-elementor')}
                            value={attributes.source || 'media'}
                            options={[
                                { value: 'media', label: __('Media library', 'portfolio-elementor') },
                                { value: 'instagram', label: __('Instagram', 'portfolio-elementor') },
                            ]}
                            onChange={(newSource) => setAttributes({ source: newSource })}
                        />
                        {attributes.source === 'instagram' && (
                            <>
                            <RangeControl
                                label={__('Instagram: number of posts', 'portfolio-elementor')}
                                value={attributes.instagram_limit}
                                onChange={(newLimit) => setAttributes({ instagram_limit: newLimit })}
                                min={1}
                                max={50}
                                step={1}
                            />
                            <SelectControl
                                label={__('Instagram: image links to', 'portfolio-elementor')}
                                value={attributes.instagram_link || 'lightbox'}
                                options={[
                                    { value: 'lightbox', label: __('Image (with lightbox)', 'portfolio-elementor') },
                                    { value: 'instagram', label: __('Post on Instagram (new tab)', 'portfolio-elementor') },
                                ]}
                                onChange={(newLink) => setAttributes({ instagram_link: newLink })}
                            />
                            {typeof powerfolioInstagramData !== 'undefined' && (
                                <p>
                                    {powerfolioInstagramData.connected
                                        ? __('Posts come from the account connected in PowerFolio > Instagram.', 'portfolio-elementor')
                                        : __('No Instagram account connected yet. Add your access token in PowerFolio > Instagram.', 'portfolio-elementor')}
                                    {' '}
                                    <a href={powerfolioInstagramData.settingsUrl} target="_blank" rel="noopener noreferrer">{__('Open settings', 'portfolio-elementor')}</a>
                                </p>
                            )}
                            </>
                        )}
                        </>
                    ) : (
                        <p><strong>{__('Instagram as images source', 'portfolio-elementor')}</strong> {'🔒 '}{__('(PRO)', 'portfolio-elementor')}</p>
                    )}

                    {!(isProVersion && attributes.source === 'instagram') && (
                    <>
                    <MediaUpload
                        onSelect={(images) => {
                            const imageIds = images.map((image) => image.id);
                            const newImageCustomUrls = { ...attributes.imageCustomUrls };
                        
                            // Add new image IDs and remove deleted image IDs from custom URLs
                            Object.keys(newImageCustomUrls).forEach((key) => {
                                if (!imageIds.includes(parseInt(key))) {
                                    delete newImageCustomUrls[key];
                                }
                            });
                        
                            imageIds.forEach((id) => {
                                if (!newImageCustomUrls.hasOwnProperty(id)) {
                                    newImageCustomUrls[id] = '';
                                }
                            });
                        
                            setAttributes({ imageIds, imageCustomUrls: newImageCustomUrls });
                        }}
                        allowedTypes={['image']}
                        multiple
                        gallery
                        value={attributes.imageIds}
                        render={({ open }) => (
                            <Button onClick={open} isPrimary>
                                {attributes.imageIds.length === 0
                                    ? __('Add Images', 'portfolio-elementor')
                                    : __('Edit Gallery', 'portfolio-elementor')}
                            </Button>
                        )}
                    />

                    {attributes.imageIds.map((imageId, index) => {
                        const image = wp.media.attachment(imageId);
                   
                        const imageUrl = image.get('url');
                        return (
                            <PanelBody key={imageId} title={__('Image', 'portfolio-elementor') + ' ' + (index + 1)} initialOpen={false}>
                                <img src={imageUrl} alt="" />
                                <TextControl
                                    label={__('Item Title', 'portfolio-elementor')}
                                    value={attributes.listTitle[imageId] || ''}
                                    onChange={(newTitle) => {
                                        const newListTitle = {
                                            ...attributes.listTitle,
                                            [imageId]: newTitle,
                                        };
                                        setAttributes({ listTitle: newListTitle });
                                    }}
                                />

                                <TextControl
                                    label={__('Item Tag (to use with filter)', 'portfolio-elementor')}
                                    value={attributes.imageTags[imageId] || ''}
                                    onChange={(newText) => {
                                        if (imageId) {
                                            const newImageTags = {
                                                ...attributes.imageTags,
                                                [imageId]: newText,
                                            };
                                            setAttributes({ imageTags: newImageTags });
                                        }
                                    }}
                                />

                                <TextareaControl
                                    label={__('Item Description/Short Text', 'portfolio-elementor')}
                                    value={attributes.listContent[imageId] || ''}
                                    onChange={(newContent) => {
                                        if (imageId) {
                                            const newListContent = {
                                                ...attributes.listContent,
                                                [imageId]: newContent,
                                            };
                                            setAttributes({ listContent: newListContent });
                                        }
                                    }}
                                />

                                {isProVersion ? (
                                    <>

                                    <SelectControl
                                        label={__('Image links to', 'portfolio-elementor')}
                                        value={attributes.linkTo[imageId] || 'image'}
                                        options={[
                                            { value: 'image', label: __('Image (with lightbox)', 'portfolio-elementor') },
                                            { value: 'link', label: __('Custom URL', 'portfolio-elementor') },
                                        ]}
                                        onChange={(newLinkTo) => {
                                            const newLinkToValues = {
                                                ...attributes.linkTo,
                                                [imageId]: newLinkTo,
                                            };
                                            setAttributes({ linkTo: newLinkToValues });
                                        }}
                                    />

                                    <URLInput
                                        label={__('Item Custom Link', 'portfolio-elementor')}
                                        value={attributes.imageCustomUrls[imageId] || ''}
                                        onChange={(newUrl) => {
                                            const newImageCustomUrls = {
                                                ...attributes.imageCustomUrls,
                                                [imageId]: newUrl,
                                            };
                                            setAttributes({ imageCustomUrls: newImageCustomUrls });
                                        }}
                                    />     

                                
                                    </>
                                ) : (
                                    <>
                                    </>
                                )}
                                                           
                            </PanelBody>
                        );
                    })}
                    </>
                    )}
                    {isProVersion ? (
                        <>
                        </>
                    ) : (
                        <RawHTML>{powerfolioBlockData.upgradeMessage}</RawHTML>
                    )} 

                </PanelBody>                           

                <PanelBody title={__('Layout & Customization', 'portfolio-elementor')} initialOpen={true}>                    
                    {/* Style */}
                    <SelectControl
                        label={__('Style', 'portfolio-elementor')}
                        value={attributes.style}
                        options={styleOptionsArray}
                        onChange={(newStyle) => {
                            setAttributes({ style: newStyle });
                            setSelectedStyle(newStyle);
                        }}
                    />

                    {/* Hover */}
                    <SelectControl
                        label={__('CSS Effect on Hover', 'portfolio-elementor')}
                        value={attributes.hover}
                        options={hoverOptionsArray}
                        onChange={(newHover) => setAttributes({ hover: newHover })}
                    />

                    {/* Link To */}
                    <SelectControl
                        label={__('Link To', 'portfolio-elementor')}
                        value={attributes.linkto}
                        options={linkToOptionsArray}
                        onChange={(newLinkTo) => setAttributes({ linkto: newLinkTo })}
                    />

                    {/* Columns */}
                    { (selectedStyle === 'box' || selectedStyle === 'masonry') && (
                        <SelectControl
                            label={__('Columns', 'portfolio-elementor')}
                            value={attributes.columns}
                            options={columnOptionsArray}
                            onChange={(newColumns) => setAttributes({ columns: newColumns })}
                        />
                    )}

                    {/* Margin */}
                    { (selectedStyle === 'box' || selectedStyle === 'masonry' || selectedStyle === 'grid_builder') && (
                        <ToggleControl
                            label={__('Use item margin?', 'portfolio-elementor')}
                            checked={attributes.margin}
                            onChange={(newMargin) => setAttributes({ margin: newMargin })}
                        />
                    )}                    

                    {/* PRO VERSION ONLY */}  
                    {isProVersion ? (
                        <>

                        {/* Columns Mobile */}   
                        <SelectControl
                            label={__('Columns Mobile', 'portfolio-elementor')}
                            value={attributes.columns_mobile}
                            options={columnMobileOptionsArray}
                            onChange={(newColumnsMobile) => setAttributes({ columns_mobile: newColumnsMobile })}
                        />

                        {/* Additional Margin */}    
                        {attributes.margin && (
                            <RangeControl
                                label={__('Additional Margin (px)', 'portfolio-elementor')}
                                value={attributes.margin_size}
                                onChange={(newMarginSize) => setAttributes({ margin_size: newMarginSize })}
                                min={0}
                                max={20}
                                step={1}
                            />
                        )}

                        {/* Zoom Effect */}   
                        <ToggleControl
                            label={__('Zoom Effect', 'portfolio-elementor')}
                            checked={attributes.zoom_effect}
                            onChange={(newZoomEffect) => setAttributes({ zoom_effect: newZoomEffect })}
                        />

                        {/* Entrance Animation */}
                        <SelectControl
                            label={__('Entrance Animation', 'portfolio-elementor')}
                            help={__('Animates the items when they enter the screen. Disabled for visitors who prefer reduced motion.', 'portfolio-elementor')}
                            value={attributes.entrance_animation}
                            options={entranceOptionsArray}
                            onChange={(newEntrance) => setAttributes({ entrance_animation: newEntrance })}
                        />                        

                        {/* Hide Item Title */}   
                        <ToggleControl
                            label={__('Hide Item Title', 'portfolio-elementor')}
                            checked={attributes.item_hide_title}
                            onChange={(newItemHideTitle) => setAttributes({ item_hide_title: newItemHideTitle })}
                        />

                        {/* Hide Item Category */}   
                        <ToggleControl
                            label={__('Hide Item Category', 'portfolio-elementor')}
                            checked={attributes.hide_item_category}
                            onChange={(newHideItemCategory) => setAttributes({ hide_item_category: newHideItemCategory })}
                        />

                        {/* Box Height */}
                        { (selectedStyle === 'box' || selectedStyle === 'specialgrid5' || selectedStyle === 'specialgrid6') && (
                            <RangeControl
                                label={__('Box Height (px)', 'portfolio-elementor')}
                                value={attributes.box_height}
                                onChange={(newBoxHeight) => setAttributes({ box_height: newBoxHeight })}
                                min={10}
                                max={800}
                                step={10}
                            />
                        )}    

                        {/* Text Transform */}
                        <SelectControl
                            label={__('Text Transform', 'portfolio-elementor')}
                            value={attributes.text_transform}
                            options={[
                                { value: '', label: __('None', 'portfolio-elementor') },
                                { value: 'uppercase', label: __('UPPERCASE', 'portfolio-elementor') },
                                { value: 'lowercase', label: __('lowercase', 'portfolio-elementor') },
                                { value: 'capitalize', label: __('Capitalize', 'portfolio-elementor') },
                            ]}
                            onChange={(newTextTransform) => setAttributes({ text_transform: newTextTransform })}
                        />

                        {/* Text Align */}
                        <SelectControl
                            label={__('Text Align', 'portfolio-elementor')}
                            value={attributes.text_align}
                            options={[
                                { label: __('Center', 'portfolio-elementor'), value: 'center' },
                                { label: __('Left', 'portfolio-elementor'), value: 'left' },
                                { label: __('Right', 'portfolio-elementor'), value: 'right' },
                            ]}
                            onChange={(value) => {
                                setAttributes({ text_align: value });
                            }}
                        />

                        {/* Border Radius */}
                        <RangeControl
                            label={__("Border Radius", "powerfolio")}
                            value={attributes.borderRadius}
                            min={0}
                            max={100}
                            onChange={(borderRadius) => setAttributes({ borderRadius })}
                        />

                        {/* Border Size */}
                        <RangeControl
                            label={__('Item: Border Size', 'portfolio-elementor')}
                            value={attributes.border_size}
                            onChange={(value) => setAttributes({ border_size: value })}
                            min={0}
                            max={40}
                        />

                       
                        </>
                    ) : (
                        <RawHTML>{powerfolioBlockData.upgradeMessage}</RawHTML>
                    )} 

                </PanelBody>

                <GridExtrasPanel attributes={attributes} setAttributes={setAttributes} />

                <PanelBody title={__('Category Filter Options', 'portfolio-elementor')} initialOpen={false}>
                    <ToggleControl
                        label={__('Show Filter', 'portfolio-elementor')}
                        checked={attributes.showfilter}
                        onChange={(newShowFilter) => setAttributes({ showfilter: newShowFilter })}
                    />

                    <ToggleControl
                        label={__('Show All Button', 'portfolio-elementor')}
                        checked={attributes.showallbtn}
                        onChange={(newShowAllBtn) => setAttributes({ showallbtn: newShowAllBtn })}
                    />
                      
                    {isProVersion ? (
                        <>
                        <TextControl
                            label={__('Customize "All" button text', 'portfolio-elementor')}
                            value={attributes.tax_text}
                            onChange={(newTaxText) => setAttributes({ tax_text: newTaxText })}
                        />  
                        <SelectControl
                            label={__('Filter: Text Transform', 'portfolio-elementor')}
                            value={attributes.filter_text_transform}
                            options={[
                                { label: __('None', 'portfolio-elementor'), value: '' },
                                { label: __('UPPERCASE', 'portfolio-elementor'), value: 'uppercase' },
                                { label: __('lowercase', 'portfolio-elementor'), value: 'lowercase' },
                                { label: __('Capitalize', 'portfolio-elementor'), value: 'capitalize' },
                            ]}
                            onChange={(filter_text_transform) =>
                                setAttributes({ filter_text_transform })
                            }
                        />
                        <RangeControl
                            label={__('Filter: Border Radius', 'portfolio-elementor')}
                            value={attributes.filter_border_radius}
                            onChange={(filter_border_radius) =>
                                setAttributes({ filter_border_radius })
                            }
                            min={0}
                            max={50}
                        />  
                        </>     
                    ) : (
                        <RawHTML>{powerfolioBlockData.upgradeMessage}</RawHTML>
                    )}           
                </PanelBody>

                <PanelBody title={__('SEO & Lightbox', 'portfolio-elementor')} initialOpen={false}>
                    <ToggleControl
                        label={__('Schema.org markup (SEO)', 'portfolio-elementor')}
                        help={__('Adds ImageGallery structured data (JSON-LD) for the images of this grid.', 'portfolio-elementor')}
                        checked={attributes.enable_schema}
                        onChange={(value) => setAttributes({ enable_schema: value })}
                    />

                    {isProVersion ? (
                        <>
                        <ToggleControl
                            label={__('Deep link to lightbox items', 'portfolio-elementor')}
                            help={__('Updates the page URL when a lightbox item is opened, so the link opens the same item.', 'portfolio-elementor')}
                            checked={attributes.deep_link}
                            onChange={(value) => setAttributes({ deep_link: value })}
                        />
                        <ToggleControl
                            label={__('Image protection', 'portfolio-elementor')}
                            help={__('Blocks right click and dragging on the images of this grid and its lightbox.', 'portfolio-elementor')}
                            checked={attributes.image_protection}
                            onChange={(value) => setAttributes({ image_protection: value })}
                        />
                        {attributes.image_protection && (
                            <TextControl
                                label={__('Image protection message', 'portfolio-elementor')}
                                help={__('Optional. Shown when someone right clicks an image. Leave empty to show nothing.', 'portfolio-elementor')}
                                value={attributes.image_protection_message}
                                onChange={(value) => setAttributes({ image_protection_message: value })}
                            />
                        )}
                        </>
                    ) : (
                        <RawHTML>{powerfolioBlockData.upgradeMessage}</RawHTML>
                    )}
                </PanelBody>

                <PanelBody title={__('Colors', 'portfolio-elementor')} initialOpen={false}> 

                    {/* Hover */}
                    <PanelBody title={__('Item: Background Color on Hover', 'portfolio-elementor')} initialOpen={false}>
                        <ColorPicker
                            label={__('Item: Background Color on Hover', 'portfolio-elementor')}
                            color={attributes.bgColor}
                            onChangeComplete={(newColor) => setAttributes({ bgColor: newColor.hex })}
                        />                           
                    </PanelBody>                    


                    <PanelBody title={__('Filter: Background Color', 'portfolio-elementor')} initialOpen={false}>
                        <ColorPicker
                            label={__('Filter: Background Color', 'portfolio-elementor')}
                            color={attributes.filter_bgcolor}
                            onChangeComplete={(value) =>
                                setAttributes({ filter_bgcolor: value.hex })
                            }
                        />

                    </PanelBody>
                    <PanelBody title={__('Filter: Background Color (active item)', 'portfolio-elementor')} initialOpen={false}>                           
                        <ColorPicker
                            label={__('Filter: Background Color (active item)', 'portfolio-elementor')}
                            color={attributes.filter_bgcolor_active}
                            onChangeComplete={(value) =>
                                setAttributes({ filter_bgcolor_active: value.hex })
                            }
                        />
                    </PanelBody>

                    {/* Other PanelBody components */}
                    {isProVersion ? (
                        <>
                            {/* Border Color */}
                        <PanelBody title={__('Item: Border Color', 'portfolio-elementor')} initialOpen={false}> 
                            <ColorPicker
                                label={__('Item: Border Color', 'portfolio-elementor')}
                                color={attributes.item_bordercolor}
                                onChangeComplete={(value) =>
                                    setAttributes({ item_bordercolor: value.hex })
                                }
                            />
                        </PanelBody>
                        </>
                    ) : (
                        <RawHTML>{powerfolioBlockData.upgradeMessage}</RawHTML>
                    )}     
                    </PanelBody>                      
               
               
            </InspectorControls>

            <ServerSideRender
                block="powerfolio/image-gallery-block"
                attributes={{
                    enable_schema: attributes.enable_schema,
                    deep_link: attributes.deep_link,
                    image_protection: attributes.image_protection,
                    image_protection_message: attributes.image_protection_message,
                    hover: attributes.hover,
                    entrance_animation: attributes.entrance_animation,
                    columns: attributes.columns,
                    postsperpage: attributes.postsperpage,
                    type: attributes.type,
                    showfilter: attributes.showfilter,
                    showallbtn: attributes.showallbtn,
                    tax_text: attributes.tax_text,
                    style: attributes.style,
                    margin: attributes.margin,
                    linkto: attributes.linkto,
                    bgColor: attributes.bgColor,
                    margin_size: attributes.margin_size,
                    box_height: attributes.box_height,
                    text_transform: attributes.text_transform,
                    text_align: attributes.text_align,
                    borderRadius: attributes.borderRadius,
                    border_size: attributes.border_size,
                    item_bordercolor: attributes.item_bordercolor,
                    filter_bgcolor: attributes.filter_bgcolor,
                    filter_bgcolor_active: attributes.filter_bgcolor_active,
                    filter_text_transform: attributes.filter_text_transform,
                    filter_border_radius: attributes.filter_border_radius,
                    imageIds: attributes.imageIds,
                    imageCustomUrls: attributes.imageCustomUrls,
                    imageTags: attributes.imageTags,
                    listTitle: attributes.listTitle,
                    listContent: attributes.listContent,
                    linkTo: attributes.linkTo,
                    source: attributes.source,
                    instagram_limit: attributes.instagram_limit,
                    instagram_link: attributes.instagram_link
                }}
            />
        </div>
    );
}