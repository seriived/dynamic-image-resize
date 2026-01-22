// Wait for all dependencies to load
wp.domReady(function() {
    console.log('🎯 DIR: domReady fired');
    
    if (typeof wp === 'undefined') {
        console.error('❌ DIR: wp still not defined after domReady');
        return;
    }
    
    if (!wp.hooks || !wp.compose || !wp.element || !wp.blockEditor || !wp.components) {
        console.error('❌ DIR: Missing required WordPress packages', {
            hooks: !!wp.hooks,
            compose: !!wp.compose,
            element: !!wp.element,
            blockEditor: !!wp.blockEditor,
            components: !!wp.components
        });
        return;
    }
    
    console.log('✅ DIR: All WordPress packages available');
    
    const { addFilter } = wp.hooks;
    const { createHigherOrderComponent } = wp.compose;
    const { Fragment, Component } = wp.element;
    const { InspectorControls } = wp.blockEditor;
    const { PanelBody, Button, Notice, Spinner, RangeControl } = wp.components;
    const { __ } = wp.i18n;

    // Check if FocalPointPicker is available
    const FocalPointPicker = wp.components.FocalPointPicker;
    const hasFocalPointPicker = typeof FocalPointPicker !== 'undefined';
    
    console.log('✅ DIR: FocalPointPicker available:', hasFocalPointPicker);
    console.log('✅ DIR: All imports successful');

    // Custom Focal Point Picker (fallback if WordPress doesn't have FocalPointPicker)
    class CustomFocalPointPicker extends Component {
        constructor(props) {
            super(props);
            this.imageRef = wp.element.createRef();
        }

        handleClick(e) {
            if (!this.imageRef.current) return;
            
            const rect = this.imageRef.current.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width;
            const y = (e.clientY - rect.top) / rect.height;
            
            this.props.onChange({
                x: Math.max(0, Math.min(1, x)),
                y: Math.max(0, Math.min(1, y))
            });
        }

        render() {
            const { url, value } = this.props;
            
            return wp.element.createElement(
                'div',
                {
                    style: {
                        position: 'relative',
                        cursor: 'crosshair',
                        border: '2px solid #2271b1',
                        borderRadius: '4px',
                        overflow: 'hidden',
                        marginBottom: '12px'
                    },
                    onClick: (e) => this.handleClick(e)
                },
                wp.element.createElement('img', {
                    ref: this.imageRef,
                    src: url,
                    style: {
                        width: '100%',
                        display: 'block'
                    },
                    alt: 'Focal point preview'
                }),
                wp.element.createElement('div', {
                    style: {
                        position: 'absolute',
                        left: (value.x * 100) + '%',
                        top: (value.y * 100) + '%',
                        width: '20px',
                        height: '20px',
                        marginLeft: '-10px',
                        marginTop: '-10px',
                        borderRadius: '50%',
                        border: '3px solid #fff',
                        boxShadow: '0 0 0 2px #2271b1, 0 2px 8px rgba(0,0,0,0.3)',
                        pointerEvents: 'none',
                        zIndex: 10
                    }
                })
            );
        }
    }

    // Add focal point control to image block
    const withFocalPointControl = createHigherOrderComponent((BlockEdit) => {
        return class extends Component {
            constructor(props) {
                super(props);
                
                this.state = {
                    focalPoint: { x: 0.5, y: 0.5 },
                    isSaving: false,
                    isSaved: true,
                    message: '',
                    isLoading: false,
                    isLoaded: false
                };
                
                console.log('🎯 DIR: Component constructor called for block:', props.name);
            }

            componentDidMount() {
                const { name, attributes } = this.props;
                let imageId = attributes.id;
                
                // For post-featured-image blocks, get the featured image ID
                if (name === 'core/post-featured-image' && !imageId) {
                    const featuredImageId = wp.data.select('core/editor')?.getEditedPostAttribute('featured_media');
                    if (featuredImageId) {
                        imageId = featuredImageId;
                        console.log('📌 DIR: Loaded featured image ID:', imageId);
                        // Update state with the actual image ID
                        this.actualImageId = imageId;
                    }
                }
                
                if ((name === 'core/image' || name === 'core/post-featured-image') && (attributes.id || imageId)) {
                    console.log('🎯 DIR: Block mounted, loading focal point for:', name);
                    this.loadFocalPoint();
                    // Apply immediately after mount
                    this.updateImageStyle();
                    
                    // Watch for DOM changes and reapply
                    this.setupImageObserver();
                }
            }

            componentWillUnmount() {
                if (this.imageObserver) {
                    this.imageObserver.disconnect();
                }
            }
            
            setupImageObserver() {
                const { clientId } = this.props;
                
                // Wait a bit for DOM to be ready
                const attachObserver = () => {
                    const rootDoc = this.getEditorDocument();
                    const blockElement = rootDoc && rootDoc.querySelector
                        ? rootDoc.querySelector(`[data-block="${clientId}"]`)
                        : null;
                    if (blockElement) {
                        this.imageObserver = new MutationObserver(() => {
                            // Reapply styles when DOM changes
                            this.updateImageStyle();
                        });
                        this.imageObserver.observe(blockElement, {
                            childList: true,
                            subtree: true,
                            attributes: true,
                            attributeFilter: ['style', 'class']
                        });
                        console.log('✅ DIR: Image observer set up');
                        return true;
                    }
                    return false;
                };

                // Try now, then retry a few times while the iframe boots
                setTimeout(() => {
                    if (!attachObserver()) {
                        setTimeout(() => {
                            if (!attachObserver()) {
                                setTimeout(attachObserver, 800);
                            }
                        }, 400);
                    }
                }, 300);

                // If an editor canvas iframe exists, re-run after it loads
                const iframe =
                    document.querySelector('iframe[name="editor-canvas"]') ||
                    document.querySelector('.block-editor-canvas iframe') ||
                    document.querySelector('.edit-post-visual-editor iframe') ||
                    document.querySelector('iframe.editor-canvas');
                if (iframe) {
                    iframe.addEventListener('load', () => {
                        console.log('🧩 DIR: Editor iframe loaded, reapplying styles');
                        this.updateImageStyle();
                        attachObserver();
                    });
                }
            }

            /**
             * Get the correct document root for querying editor elements.
             * WordPress often renders blocks inside an iframe (editor canvas).
             * This helper returns the iframe's contentDocument when present,
             * otherwise falls back to the top-level document.
             */
            getEditorDocument() {
                // Common selectors for the canvas iframe across editor versions
                const iframe =
                    document.querySelector('iframe[name="editor-canvas"]') ||
                    document.querySelector('.block-editor-canvas iframe') ||
                    document.querySelector('.edit-post-visual-editor iframe') ||
                    document.querySelector('iframe.editor-canvas');

                if (iframe && iframe.contentDocument) {
                    return iframe.contentDocument;
                }
                return document;
            }

            componentDidUpdate(prevProps, prevState) {
                // Update image style when focal point changes
                if (this.state.focalPoint !== prevState.focalPoint) {
                    this.updateImageStyle();
                }
                
                // Load focal point when image changes
                if (this.props.name === 'core/image' && 
                    this.props.attributes.id && 
                    this.props.attributes.id !== prevProps.attributes.id) {
                    console.log('🎯 DIR: Image changed, loading focal point');
                    this.loadFocalPoint();
                }
            }
            
            updateImageStyle() {
                const { focalPoint } = this.state;
                const { clientId, name } = this.props;
                const { id: imageId, url: imageUrl } = this.props.attributes;
                let { width, height, aspectRatio } = this.props.attributes;
                
                if (!imageId) return;
                
                console.log('🎨 DIR: Updating image style with focal point:', focalPoint);
                console.log('🎨 DIR: Image dimensions - Width:', width, 'Height:', height);
                
                // Apply multiple times to ensure it sticks
                const applyStyles = () => {
                    // Use the proper root (iframe or document)
                    const rootDoc = this.getEditorDocument();

                    // Try multiple selectors to find the image element
                    let imageBlock = null;
                    const tryFindIn = (doc) => {
                        if (!doc || !doc.querySelector) return null;
                        // Try 1: Standard block with data-block attribute
                        let el = doc.querySelector(`[data-block="${clientId}"] img`);
                        if (el) return el;
                        // Try 2: Block by ID
                        el = doc.querySelector(`#block-${clientId} img`);
                        if (el) return el;
                        // Try 3: Direct img with data-id matching clientId
                        el = doc.querySelector(`img[data-id="${clientId}"]`);
                        if (el) return el;
                        // Try 4: Search by image ID in all images
                        if (imageId) {
                            el = doc.querySelector(`.wp-image-${imageId}`);
                            if (el) return el;
                            const allImages = doc.querySelectorAll('.block-editor-block-list__block img, .wp-block-image img, figure img, img');
                            for (const img of allImages) {
                                if (img.src && (img.src.includes(`-${imageId}`) || img.src.includes(`/${imageId}/`))) {
                                    return img;
                                }
                                if (img.dataset && img.dataset.id == imageId) {
                                    return img;
                                }
                            }
                        }
                        // Try 5: Featured image structure
                        el = doc.querySelector(`[data-block="${clientId}"] figure img`);
                        if (el) return el;
                        // Try 6: Selected block
                        el = doc.querySelector('.is-selected img, .has-child-selected img');
                        if (el) return el;
                        return null;
                    };
                    
                    console.log('🔍 DIR: Searching for image with clientId:', clientId);
                    
                    // search in iframe first, then in top document
                    imageBlock = tryFindIn(rootDoc) || tryFindIn(document);
                    
                    if (!imageBlock) {
                        console.warn('⚠️ DIR: Image element not found for clientId:', clientId);
                        console.log('📊 Available blocks:', rootDoc.querySelectorAll('[data-block]').length);
                        console.log('📊 Available images:', rootDoc.querySelectorAll('img').length);
                        
                        // Log what blocks are available
                        const blocks = rootDoc.querySelectorAll('[data-block]');
                        console.log('📊 Block IDs:', Array.from(blocks).slice(0, 5).map(b => b.getAttribute('data-block')));
                        
                        return false;
                    }
                    
                    console.log('✅ DIR: Found image element');
                    
                    // Apply focal point positioning with !important via cssText
                    imageBlock.style.setProperty('object-fit', 'cover', 'important');
                    imageBlock.style.setProperty('object-position', 
                        `${Math.round(focalPoint.x * 100)}% ${Math.round(focalPoint.y * 100)}%`, 
                        'important'
                    );
                    
                    // Find the figure container
                    const figure = imageBlock.closest('figure');
                    
                    // If only one dimension present, calculate the missing side
                    if (width && !height && aspectRatio && /^\d+\/\d+$/.test(aspectRatio)) {
                        const [rw, rh] = aspectRatio.split('/').map(Number);
                        if (rw > 0 && rh > 0) {
                            height = Math.round((Number(width) / rw) * rh);
                            console.log('ℹ️ DIR: Calculated height from aspectRatio:', height);
                        }
                    } else if (height && !width && aspectRatio && /^\d+\/\d+$/.test(aspectRatio)) {
                        const [rw, rh] = aspectRatio.split('/').map(Number);
                        if (rw > 0 && rh > 0) {
                            width = Math.round((Number(height) / rh) * rw);
                            console.log('ℹ️ DIR: Calculated width from aspectRatio:', width);
                        }
                    }

                    if (width && height) {
                        // Explicit dimensions set - apply them forcefully
                        if (figure) {
                            figure.style.setProperty('width', width + 'px', 'important');
                            figure.style.setProperty('height', height + 'px', 'important');
                            figure.style.setProperty('overflow', 'hidden', 'important');
                            figure.style.setProperty('display', 'block', 'important');
                            // Prefer modern aspect-ratio to prevent layout gaps
                            figure.style.setProperty('aspect-ratio', `${width} / ${height}`);
                        }
                        imageBlock.style.setProperty('width', '100%', 'important');
                        imageBlock.style.setProperty('height', '100%', 'important');
                        console.log('✅ DIR: Applied dimensions:', width, 'x', height);
                        
                        // Also swap the src to the dynamically cropped URL so the preview
                        // exactly matches the frontend render (server-side crop)
                        try {
                            const media = (typeof wp !== 'undefined' && wp.data?.select('core').getMedia)
                                ? wp.data.select('core').getMedia(imageId)
                                : null;
                            const baseSrc = (media && media.source_url) ? media.source_url : (imageBlock.src ? imageBlock.src.split('?')[0] : null);
                            if (baseSrc) {
                                const params = new URLSearchParams();
                                params.set('width', String(width));
                                params.set('height', String(height));
                                params.set('focal_x', String(Math.round(focalPoint.x * 100)));
                                params.set('focal_y', String(Math.round(focalPoint.y * 100)));
                                
                                const newSrc = `${baseSrc}?${params.toString()}`;
                                const current = imageBlock.src || '';
                                const needsUpdate =
                                    current.split('?')[0] !== baseSrc ||
                                    !current.includes(`width=${width}`) ||
                                    !current.includes(`height=${height}`) ||
                                    !current.includes(`focal_x=${Math.round(focalPoint.x * 100)}`) ||
                                    !current.includes(`focal_y=${Math.round(focalPoint.y * 100)}`);
                                
                                // Update when any dimension or focal changed (prevents flicker loops otherwise)
                                if (needsUpdate) {
                                    // Remove srcset/sizes so the browser doesn't pick a conflicting candidate
                                    if (imageBlock.hasAttribute('srcset')) {
                                        imageBlock.removeAttribute('srcset');
                                    }
                                    if (imageBlock.hasAttribute('sizes')) {
                                        imageBlock.removeAttribute('sizes');
                                    }
                                    imageBlock.src = newSrc;
                                    console.log('🔁 DIR: Updated editor image src for exact preview', newSrc);
                                }
                            }
                        } catch (e) {
                            console.warn('DIR: Failed to update preview src', e);
                        }
                    } else {
                        // No explicit dimensions - apply to container with aspect ratio
                        if (figure) {
                            const naturalWidth = imageBlock.naturalWidth;
                            const naturalHeight = imageBlock.naturalHeight;
                            
                            if (naturalWidth && naturalHeight) {
                                const maxSize = 600;
                                let displayWidth, displayHeight;
                                
                                if (naturalWidth > naturalHeight) {
                                    displayWidth = Math.min(maxSize, naturalWidth);
                                    displayHeight = (displayWidth / naturalWidth) * naturalHeight;
                                } else {
                                    displayHeight = Math.min(maxSize, naturalHeight);
                                    displayWidth = (displayHeight / naturalHeight) * naturalWidth;
                                }
                                
                                figure.style.setProperty('width', displayWidth + 'px', 'important');
                                figure.style.setProperty('height', displayHeight + 'px', 'important');
                                figure.style.setProperty('overflow', 'hidden', 'important');
                                figure.style.setProperty('aspect-ratio', `${displayWidth} / ${displayHeight}`);
                                imageBlock.style.setProperty('width', '100%', 'important');
                                imageBlock.style.setProperty('height', '100%', 'important');
                                
                                console.log('✅ DIR: Applied natural dimensions with max size');
                                
                                // Also update preview src to dynamic URL for best parity
                                try {
                                    const media = (typeof wp !== 'undefined' && wp.data?.select('core').getMedia)
                                        ? wp.data.select('core').getMedia(imageId)
                                        : null;
                                    const baseSrc = (media && media.source_url) ? media.source_url : (imageBlock.src ? imageBlock.src.split('?')[0] : null);
                                    if (baseSrc) {
                                        const params = new URLSearchParams();
                                        params.set('width', String(Math.round(displayWidth)));
                                        params.set('height', String(Math.round(displayHeight)));
                                        params.set('focal_x', String(Math.round(focalPoint.x * 100)));
                                        params.set('focal_y', String(Math.round(focalPoint.y * 100)));
                                        const newSrc = `${baseSrc}?${params.toString()}`;
                                        const current = imageBlock.src || '';
                                        const needsUpdate =
                                            current.split('?')[0] !== baseSrc ||
                                            !current.includes(`width=${Math.round(displayWidth)}`) ||
                                            !current.includes(`height=${Math.round(displayHeight)}`) ||
                                            !current.includes(`focal_x=${Math.round(focalPoint.x * 100)}`) ||
                                            !current.includes(`focal_y=${Math.round(focalPoint.y * 100)}`);
                                        if (needsUpdate) {
                                            if (imageBlock.hasAttribute('srcset')) {
                                                imageBlock.removeAttribute('srcset');
                                            }
                                            if (imageBlock.hasAttribute('sizes')) {
                                                imageBlock.removeAttribute('sizes');
                                            }
                                            imageBlock.src = newSrc;
                                            console.log('🔁 DIR: Updated editor image src (natural size) for exact preview', newSrc);
                                        }
                                    }
                                } catch (e) {
                                    console.warn('DIR: Failed to update preview src (natural size)', e);
                                }
                            }
                        }
                    }
                    
                    console.log('✅ DIR: Applied focal point to editor image');
                    return true;
                };
                
                // Try immediately
                setTimeout(() => {
                    if (!applyStyles()) {
                        // Try again if failed
                        setTimeout(applyStyles, 200);
                    }
                }, 50);
                
                // Also try after a longer delay to catch lazy-loaded images
                setTimeout(applyStyles, 500);
            }

            loadFocalPoint() {
                let imageId = this.props.attributes.id;
                
                // Use actualImageId if we set it in componentDidMount  
                if (this.actualImageId) {
                    imageId = this.actualImageId;
                }
                
                // For post-featured-image, try to get featured media
                if (this.props.name === 'core/post-featured-image' && !imageId) {
                    imageId = wp.data.select('core/editor')?.getEditedPostAttribute('featured_media');
                }
                
                if (!imageId || this.state.isLoaded) {
                    return;
                }

                console.log('📥 DIR: Loading focal point for image:', imageId);
                this.setState({ isLoading: true });

                fetch(`${dirGutenberg.ajaxUrl}?action=dir_get_focal_point&attachment_id=${imageId}&nonce=${dirGutenberg.nonce}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.data) {
                            console.log('✅ DIR: Loaded focal point:', data.data);
                            this.setState({
                                focalPoint: {
                                    x: data.data.x / 100,
                                    y: data.data.y / 100
                                },
                                isSaved: true,
                                isLoading: false,
                                isLoaded: true
                            }, () => {
                                // Apply the loaded focal point to the image
                                this.updateImageStyle();
                            });
                        } else {
                            console.log('ℹ️ DIR: No focal point saved, using default');
                            this.setState({ 
                                isLoading: false,
                                isLoaded: true 
                            });
                        }
                    })
                    .catch(error => {
                        console.error('❌ DIR: Error loading focal point:', error);
                        this.setState({ 
                            isLoading: false,
                            isLoaded: true
                        });
                    });
            }

            saveFocalPoint() {
                let imageId = this.props.attributes.id;
                
                // Use actualImageId if available
                if (this.actualImageId) {
                    imageId = this.actualImageId;
                }
                
                // For post-featured-image, get featured media
                if (this.props.name === 'core/post-featured-image' && !imageId) {
                    imageId = wp.data.select('core/editor')?.getEditedPostAttribute('featured_media');
                }
                
                if (!imageId) {
                    console.error('❌ DIR: No image ID found for saving');
                    return;
                }

                this.setState({ isSaving: true, message: '' });

                const focalX = Math.round(this.state.focalPoint.x * 100);
                const focalY = Math.round(this.state.focalPoint.y * 100);

                console.log('💾 DIR: Saving focal point for image', imageId, ':', focalX, focalY);

                const formData = new FormData();
                formData.append('action', 'dir_save_focal_point');
                formData.append('nonce', dirGutenberg.nonce);
                formData.append('attachment_id', imageId);
                formData.append('focal_x', focalX);
                formData.append('focal_y', focalY);

                fetch(dirGutenberg.ajaxUrl, {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        console.log('✅ DIR: Save response:', data);
                        this.setState({
                            isSaving: false,
                            isSaved: true,
                            message: data.success ? dirGutenberg.i18n.saved : dirGutenberg.i18n.error
                        });
                        
                        setTimeout(() => {
                            this.setState({ message: '' });
                        }, 3000);
                    })
                    .catch(error => {
                        console.error('❌ DIR: Save error:', error);
                        this.setState({
                            isSaving: false,
                            message: dirGutenberg.i18n.error
                        });
                    });
            }

            render() {
                const { name, attributes, setAttributes } = this.props;
                const { id: imageId, url: imageUrl, width, height } = attributes;
                const { focalPoint, isSaving, isSaved, message, isLoading } = this.state;

                // Add controls to both image and post-featured-image blocks
                if (name !== 'core/image' && name !== 'core/post-featured-image') {
                    return wp.element.createElement(BlockEdit, this.props);
                }
                
                // For post-featured-image, get the attachment ID differently
                let actualImageId = imageId;
                if (name === 'core/post-featured-image' && !actualImageId) {
                    // Try to get from post meta
                    const postId = wp.data.select('core/editor')?.getCurrentPostId();
                    const postMeta = wp.data.select('core/editor')?.getEditedPostAttribute('meta');
                    const featuredImageId = wp.data.select('core/editor')?.getEditedPostAttribute('featured_media');
                    if (featuredImageId) {
                        actualImageId = featuredImageId;
                        console.log('📌 DIR: Using featured image ID:', actualImageId);
                    }
                }
                
                // Update imageId for rest of component
                if (actualImageId && actualImageId !== imageId) {
                    // Use the actual image ID we found
                    imageId = actualImageId;
                    
                    // Get the image URL if we don't have it
                    if (!imageUrl && imageId) {
                        const media = wp.data.select('core').getMedia(imageId);
                        if (media && media.source_url) {
                            imageUrl = media.source_url;
                        }
                    }
                }

                // Only show if image has been uploaded
                if (!imageId || !imageUrl) {
                    return wp.element.createElement(BlockEdit, this.props);
                }

                console.log('🎨 DIR: Rendering focal point panel for image:', imageId);

                // Choose which picker to use
                const PickerComponent = hasFocalPointPicker ? FocalPointPicker : CustomFocalPointPicker;

                // Apply focal point styling to the image in the editor
                const focalPointStyle = {
                    objectFit: 'cover',
                    objectPosition: `${Math.round(focalPoint.x * 100)}% ${Math.round(focalPoint.y * 100)}%`,
                    width: width ? `${width}px` : 'auto',
                    height: height ? `${height}px` : 'auto'
                };

                return wp.element.createElement(
                    Fragment,
                    null,
                    wp.element.createElement(
                        'div',
                        {
                            className: 'dir-focal-point-wrapper',
                            'data-focal-x': focalPoint.x,
                            'data-focal-y': focalPoint.y
                        },
                        wp.element.createElement(BlockEdit, this.props)
                    ),
                    wp.element.createElement(
                        InspectorControls,
                        null,
                        wp.element.createElement(
                            PanelBody,
                            {
                                title: dirGutenberg.i18n.title,
                                initialOpen: true,
                                icon: 'location'
                            },
                            isLoading ? wp.element.createElement(
                                'div',
                                { style: { textAlign: 'center', padding: '20px' } },
                                wp.element.createElement(Spinner),
                                wp.element.createElement('p', { style: { marginTop: '10px' } }, dirGutenberg.i18n.loading)
                            ) : wp.element.createElement(
                                Fragment,
                                null,
                                wp.element.createElement(
                                    'p',
                                    { style: { fontSize: '13px', color: '#666', marginBottom: '16px' } },
                                    dirGutenberg.i18n.description
                                ),
                                wp.element.createElement(PickerComponent, {
                                    url: imageUrl,
                                    value: focalPoint,
                                    onChange: (newFocalPoint) => {
                                        console.log('🎯 DIR: Focal point changed:', newFocalPoint);
                                        this.setState({
                                            focalPoint: newFocalPoint,
                                            isSaved: false
                                        });
                                        // Force re-render to update image preview
                                        this.forceUpdate();
                                    }
                                }),
                                (!width || !height) && wp.element.createElement(
                                    'div',
                                    {
                                        style: {
                                            marginBottom: '12px',
                                            marginTop: '12px',
                                            padding: '12px',
                                            background: '#fff3cd',
                                            borderLeft: '4px solid #f0b429',
                                            borderRadius: '4px',
                                            fontSize: '12px',
                                            lineHeight: '1.5'
                                        }
                                    },
                                    wp.element.createElement('strong', null, '💡 Tip: Set Image Dimensions'),
                                    wp.element.createElement('br'),
                                    'For best focal point preview in editor, set width and height.',
                                    wp.element.createElement('br'),
                                    wp.element.createElement('br'),
                                    'In Block settings above, look for "Width" and "Height" fields.',
                                    wp.element.createElement('br'),
                                    wp.element.createElement('em', {style: {fontSize: '11px'}}, 'Example: 400 px × 400 px for square crop')
                                ),
                                wp.element.createElement(
                                    'div',
                                    { 
                                        style: { 
                                            padding: '12px', 
                                            background: isSaved ? '#d4edda' : '#fff3cd',
                                            borderRadius: '4px',
                                            marginBottom: '12px',
                                            fontSize: '13px'
                                        }
                                    },
                                    wp.element.createElement('strong', null, 'Position: '),
                                    'X: ',
                                    wp.element.createElement('strong', null, Math.round(focalPoint.x * 100) + '%'),
                                    ' | Y: ',
                                    wp.element.createElement('strong', null, Math.round(focalPoint.y * 100) + '%'),
                                    !isSaved && wp.element.createElement(
                                        'div',
                                        { style: { marginTop: '8px', color: '#d63638' } },
                                        '⚠ Don\'t forget to save!'
                                    )
                                ),
                                wp.element.createElement(
                                    'div',
                                    {
                                        style: {
                                            marginBottom: '12px',
                                            padding: '12px',
                                            background: '#e8f5e9',
                                            borderRadius: '4px',
                                            fontSize: '12px'
                                        }
                                    },
                                    wp.element.createElement('strong', null, '👁️ Live Preview Active'),
                                    wp.element.createElement('br'),
                                    'The image in the editor now shows how it will crop with this focal point!'
                                ),
                                wp.element.createElement(Button, {
                                    variant: 'primary',
                                    onClick: () => this.saveFocalPoint(),
                                    isBusy: isSaving,
                                    disabled: isSaving || isSaved,
                                    style: { width: '100%', marginBottom: '8px' }
                                }, isSaved ? '✓ ' + dirGutenberg.i18n.saved : dirGutenberg.i18n.save),
                                message && wp.element.createElement(
                                    Notice,
                                    {
                                        status: message.includes('Error') ? 'error' : 'success',
                                        isDismissible: false
                                    },
                                    message
                                ),
                                wp.element.createElement(
                                    'div',
                                    { 
                                        style: {
                                            marginTop: '16px',
                                            padding: '12px',
                                            background: '#f0f6fc',
                                            borderRadius: '4px',
                                            fontSize: '12px',
                                            lineHeight: '1.5'
                                        }
                                    },
                                    wp.element.createElement('strong', null, 'How it works:'),
                                    wp.element.createElement('br'),
                                    '• ',
                                    hasFocalPointPicker ? 'Drag the point' : 'Click on the image',
                                    ' to set where you want focus',
                                    wp.element.createElement('br'),
                                    '• The image preview updates in real-time',
                                    wp.element.createElement('br'),
                                    '• Click "Save Focal Point" to store it',
                                    wp.element.createElement('br'),
                                    '• It applies to all image sizes automatically'
                                )
                            )
                        )
                    )
                );
            }
        };
    }, 'withFocalPointControl');

    console.log('📝 DIR: Adding filter to editor.BlockEdit...');
    
    addFilter(
        'editor.BlockEdit',
        'dir/with-focal-point-control',
        withFocalPointControl
    );

    console.log('✅ DIR: Filter added successfully!');
    console.log('✅ DIR: Plugin fully initialized!');
});
