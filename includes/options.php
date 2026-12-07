<?php
defined('ABSPATH') || die('Access Denied');

class REACG_Options {
  protected $options = [
    'title' => 'Default', #string
    'template_id' => 0, #number
    'templateType' => "", #string
    'css' => '', #string
    'custom_css' => '', #string
    'type' => 'mosaic', #string thumbnails | mosaic | justified | masonry | slideshow | cube | carousel | coverflow | cards | blog | scroller
    'thumbnails' => [
      'fillContainer' => FALSE, #boolean
      'imageFit' => 'cover', #string cover | auto-height | contain
      'alignment' => 'top', #string top | center | bottom
      'aspectRatio' => '1.77', #string
      'width' => 430, #number
      'height' => 380, #number
      'columns' => 3, #number
      'gap' => 10, #number
      'itemBorder' => 0, #number
      'itemBackgroundColor' => '', #string
      'itemBorderRadius' => 0, #number
      'backgroundColor' => '', #string
      'containerPadding' => 0, #number
      'padding' => 0, #number
      'paddingColor' => '', #string
      'borderRadius' => 0, #number
      'paginationType' => 'simple', #string simple | scroll | loadMore | none
      'showAllItems' => TRUE, #boolean
      'hoverEffect' => 'zoom-in', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle | push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'showTitle' => FALSE, #boolean
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titleVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'titlePosition' => 'bottom', #string bottom | top | center | above | below
      'titleFontSize' => 25, #number
      'titleColor' => '#DDDDDD', #string
      'titleAlignment' => 'left', #string left | center | right
      'titleFontFamily' => 'Inherit', #string
      'titleMaxRowsCount' => 1, #number
      'captionMaxRowsCount' => 1, #number
      'overlayTextBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'showCaption' => FALSE, #boolean
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'captionPosition' => 'bottom', #string bottom | top | center | above | below
      'captionFontSize' => 20, #number
      'captionFontColor' => '#DDDDDD', #string
      'showDescription' => FALSE, #boolean
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionPosition' => 'below', #string above | below
      'descriptionFontSize' => 18, #number
      'descriptionFontColor' => '#DDDDDD', #string
      'descriptionMaxRowsCount' => 3, #number
      'showVideoCover' => TRUE, #boolean
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'buttonVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'buttonPosition' => 'bottom', #string bottom | top | center | above | below
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
    ],
    'mosaic' => [
      'width' => 100, #number
      'direction' => 'vertical', #string horizontal | vertical
      'gap' => 5, #number
      'backgroundColor' => '', #string
      'containerPadding' => 0, #number
      'padding' => 0, #number
      'paddingColor' => '', #string
      'rowHeight' => 200, #number
      'columns' => 3, #number
      'borderRadius' => 0, #number
      'hoverEffect' => 'overlay', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle | push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'showTitle' => FALSE, #boolean
      'titleVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titlePosition' => 'bottom', #string bottom | top | center
      'titleAlignment' => 'left', #string left | center | right
      'titleColor' => '#DDDDDD', #string
      'titleFontSize' => 25, #number
      'titleFontFamily' => 'Inherit', #string
      'titleMaxRowsCount' => 1, #number
      'captionMaxRowsCount' => 1, #number
      'overlayTextBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'paginationType' => 'simple', #string simple | none
      'showAllItems' => TRUE, #boolean
      'showCaption' => FALSE, #boolean
      'captionVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'captionPosition' => 'bottom', #string bottom | top | center
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionFontSize' => 20, #number
      'captionFontColor' => '#DDDDDD', #string
      'showVideoCover' => TRUE, #boolean
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'buttonVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'buttonPosition' => 'bottom', #string bottom | top | center
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
    ],
    'justified' => [
      'width' => 100, #number
      'gap' => 2, #number
      'backgroundColor' => '', #string
      'containerPadding' => 0, #number
      'padding' => 0, #number
      'paddingColor' => '', #string
      'rowHeight' => 300, #number
      'borderRadius' => 0, #number
      'hoverEffect' => 'overlay-icon-zoom', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle | push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'showTitle' => FALSE, #boolean
      'titleVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titlePosition' => 'bottom', #string bottom | top | center | above | below
      'titleAlignment' => 'left', #string left | center | right
      'titleColor' => '#DDDDDD', #string
      'titleFontSize' => 25, #number
      'titleFontFamily' => 'Inherit', #string
      'titleMaxRowsCount' => 1, #number
      'captionMaxRowsCount' => 1, #number
      'overlayTextBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'paginationType' => 'simple', #string simple | none
      'showAllItems' => TRUE, #boolean
      'showCaption' => FALSE, #boolean
      'captionVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'captionPosition' => 'bottom', #string bottom | top | center | above | below
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionFontSize' => 20, #number
      'captionFontColor' => '#DDDDDD', #string
      'showDescription' => FALSE, #boolean
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionPosition' => 'below', #string above | below
      'descriptionFontSize' => 18, #number
      'descriptionFontColor' => '#DDDDDD', #string
      'descriptionMaxRowsCount' => 3, #number
      'showVideoCover' => TRUE, #boolean
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'buttonVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'buttonPosition' => 'bottom', #string bottom | top | center | above | below
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
    ],
    'masonry' => [
      'width' => 100, #number
      'gap' => 20, #number
      'backgroundColor' => '', #string
      'containerPadding' => 0, #number
      'padding' => 0, #number
      'paddingColor' => '', #string
      'columns' => 3, #number
      'borderRadius' => 0, #number
      'hoverEffect' => 'shine', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle | push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'showTitle' => FALSE, #boolean
      'titleVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titlePosition' => 'bottom', #string bottom | top | center | above | below
      'titleAlignment' => 'left', #string left | center | right
      'titleColor' => '#DDDDDD', #string
      'titleFontSize' => 25, #number
      'titleFontFamily' => 'Inherit', #string
      'titleMaxRowsCount' => 1, #number
      'captionMaxRowsCount' => 1, #number
      'overlayTextBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'paginationType' => 'scroll', #string scroll | loadMore | none
      'showAllItems' => TRUE, #boolean
      'showCaption' => FALSE, #boolean
      'captionVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'captionPosition' => 'bottom', #string bottom | top | center | above | below
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionFontSize' => 20, #number
      'captionFontColor' => '#DDDDDD', #string
      'showDescription' => FALSE, #boolean
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionPosition' => 'below', #string above | below
      'descriptionFontSize' => 18, #number
      'descriptionFontColor' => '#DDDDDD', #string
      'descriptionMaxRowsCount' => 3, #number
      'showVideoCover' => TRUE, #boolean
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'buttonVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'buttonPosition' => 'bottom', #string bottom | top | center | above | below
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
    ],
    'slideshow' => [
      'layoutMode' => 'boxed', #string boxed | fullwidth | fullscreen
      'heightMode' => 'fixed', #string fixed | auto | aspectRatio | fullscreen
      'aspectRatio' => '1.77', #string
      'width' => 1080, #number
      'height' => 608, #number
      'isFullCoverImage' => TRUE, #boolean
      'isInfinite' => TRUE, #boolean
      'padding' => 0, #number
      'autoplay' => FALSE, #boolean
      'slideDuration' => 5000, #number
      'imageAnimation' => 'slideH', #string fade | blur | slideH | slideV | zoom | flip | rotate
      'isSlideshowAllowed' => TRUE, #boolean
      'canFullscreen' => FALSE, #boolean
      'showCounter' => FALSE, #boolean
      'canShare' => FALSE, #boolean
      'canDownload' => FALSE, #boolean
      'canZoom' => FALSE, #boolean
      'thumbnailsPosition' => 'none', #string top | bottom | start | end | none
      'thumbnailWidth' => 120, #number
      'thumbnailHeight' => 90, #number
      'thumbnailBorder' => 0, #number
      'thumbnailBorderColor' => '', #string
      'thumbnailBorderRadius' => 0, #number
      'thumbnailPadding' => 0, #number
      'thumbnailGap' => 5, #number
      'backgroundColor' => '#000000', #string
      'textPosition' => 'bottom', #string top | bottom | above | below
      'isTextFullWidth' => TRUE, #boolean
      'textFontFamily' => 'Inherit', #string
      'textColor' => '#DDDDDD', #string
      'textBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'showTitle' => TRUE, #bool
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titleFontSize' => 1.6, #float
      'titleAlignment' => 'left', #string
      'showDescription' => TRUE, #bool
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionFontSize' => 1.3, #float
      'descriptionMaxRowsCount' => 1, #number
      'showCaption' => FALSE, #boolean
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionFontSize' => 1.5, #float
      'captionFontColor' => '#DDDDDD', #string
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 1.3, #float
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
    ],
    'cube' => [
      'width' => 300, #number
      'height' => 300, #number
      'isInfinite' => TRUE, #boolean
      'autoplay' => TRUE, #boolean
      'slideDuration' => 3000, #number
      'playAndPauseAllowed' => FALSE, #boolean
      'backgroundColor' => '#FFFFFF', #string;
      'padding' => 0, #number;
      'shadow' => TRUE, #boolean
      'hoverEffect' => 'none', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle |push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'showTitle' => FALSE, #boolean
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titleVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'titlePosition' => 'bottom', #string bottom | top | center | above | below
      'titleFontSize' => 20, #number
      'titleColor' => '#DDDDDD', #string
      'titleAlignment' => 'left', #string left | center | right
      'titleFontFamily' => 'Inherit', #string
      'titleMaxRowsCount' => 1, #number
      'captionMaxRowsCount' => 1, #number
      'overlayTextBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'showCaption' => FALSE, #boolean
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'captionPosition' => 'bottom', #string bottom | top | center | above | below
      'captionFontSize' => 18, #number
      'captionFontColor' => '#DDDDDD', #string
      'showDescription' => FALSE, #boolean
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionPosition' => 'below', #string above | below
      'descriptionFontSize' => 18, #number
      'descriptionFontColor' => '#DDDDDD', #string
      'descriptionMaxRowsCount' => 3, #number
      'navigation' => 'none', #string none | arrows | dots | arrowsAndDots
      'arrowsSize' => 26, #number
      'arrowsColor' => 'rgba(255, 255, 255, 0.8)',
      'dotsPosition' => 'outside', #string inside | outside
      'dotsSize' => 13, #number
      'dotsGap' => 4, #number
      'activeDotColor' => '#aaaaaa', #string
      'inactiveDotsColor' => 'rgba(170, 170, 170, 0.4)', #string
      'showVideoControls' => false,
      'animationSpeed' => 500, #number
      'showVideoCover' => FALSE, #boolean
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'buttonVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'buttonPosition' => 'bottom', #string bottom | top | center | above | below
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
    ],
    'carousel' => [
      'width' => 300, #number
      'height' => 400, #number
      'backgroundColor' => '', #string;
      'padding' => 0, #number
      'autoplay' => FALSE, #boolean
      'slideDuration' => 3000, #number
      'playAndPauseAllowed' => FALSE, #boolean
      'scale' => 1, #float
      'imagesCount' => 3, #number
      'enableScrollByImagesCount' => FALSE, #boolean
      'spaceBetween' => 20, #number
      'hoverEffect' => 'none', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle | push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'showTitle' => FALSE, #boolean
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titleVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'titlePosition' => 'bottom', #string bottom | top | center | above | below
      'titleFontSize' => 20, #number
      'titleColor' => '#DDDDDD', #string
      'titleAlignment' => 'left', #string left | center | right
      'titleFontFamily' => 'Inherit', #string
      'titleMaxRowsCount' => 1, #number
      'captionMaxRowsCount' => 1, #number
      'overlayTextBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'showCaption' => FALSE, #boolean
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'captionPosition' => 'bottom', #string bottom | top | center | above | below
      'captionFontSize' => 18, #number
      'captionFontColor' => '#DDDDDD', #string
      'showDescription' => FALSE, #boolean
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionPosition' => 'below', #string above | below
      'descriptionFontSize' => 18, #number
      'descriptionFontColor' => '#DDDDDD', #string
      'descriptionMaxRowsCount' => 3, #number
      'navigation' => 'arrows', #string none | arrows | dots | arrowsAndDots
      'arrowsSize' => 26, #number
      'arrowsColor' => 'rgba(255, 255, 255, 0.8)',
      'dotsPosition' => 'outside', #string inside | outside
      'dotsSize' => 13, #number
      'dotsGap' => 4, #number
      'activeDotColor' => '#aaaaaa', #string
      'inactiveDotsColor' => 'rgba(170, 170, 170, 0.4)', #string
      'showVideoControls' => false,
      'animationSpeed' => 500, #number
      'showVideoCover' => FALSE, #boolean
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'buttonVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'buttonPosition' => 'bottom', #string bottom | top | center | above | below
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
    ],
    'cards' => [
      'width' => 500, #number
      'height' => 500, #number
      'perSlideOffset' => 20, #number
      'playAndPauseAllowed' => FALSE, #boolean
      'autoplay' => FALSE, #boolean
      'slideDuration' => 3000, #number
      'hoverEffect' => 'none', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle | push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'showTitle' => FALSE, #boolean
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titleVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'titlePosition' => 'bottom', #string bottom | top | center | above | below
      'titleFontSize' => 20, #number
      'titleColor' => '#DDDDDD', #string
      'titleAlignment' => 'left', #string left | center | right
      'titleFontFamily' => 'Inherit', #string
      'titleMaxRowsCount' => 1, #number
      'captionMaxRowsCount' => 1, #number
      'overlayTextBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'showCaption' => FALSE, #boolean
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'captionPosition' => 'bottom', #string bottom | top | center | above | below
      'captionFontSize' => 18, #number
      'captionFontColor' => '#DDDDDD', #string
      'showDescription' => FALSE, #boolean
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionPosition' => 'below', #string above | below
      'descriptionFontSize' => 18, #number
      'descriptionFontColor' => '#DDDDDD', #string
      'descriptionMaxRowsCount' => 3, #number
      'navigation' => 'arrows', #string none | arrows | dots | arrowsAndDots
      'arrowsSize' => 26, #number
      'arrowsColor' => 'rgba(255, 255, 255, 0.8)',
      'dotsPosition' => 'outside', #string inside | outside
      'dotsSize' => 13, #number
      'dotsGap' => 4, #number
      'activeDotColor' => '#aaaaaa', #string
      'inactiveDotsColor' => 'rgba(170, 170, 170, 0.4)', #string
      'showVideoControls' => false,
      'animationSpeed' => 500, #number
      'showVideoCover' => FALSE, #boolean
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'buttonVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'buttonPosition' => 'bottom', #string bottom | top | center | above | below
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
    ],
    'coverflow' => [
      'width' => 500, #number
      'height' => 700, #number
      'backgroundColor' => '', #string;
      'padding' => 0, #number
      'autoplay' => TRUE, #boolean
      'slideDuration' => 3000, #number
      'playAndPauseAllowed' => FALSE, #boolean
      'rotate' => 50, #number
      'imagesCount' => 3, #number
      'hoverEffect' => 'none', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle | push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'showTitle' => FALSE, #boolean
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titleVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'titlePosition' => 'bottom', #string bottom | top | center | above | below
      'titleFontSize' => 20, #number
      'titleColor' => '#DDDDDD', #string
      'titleAlignment' => 'left', #string left | center | right
      'titleFontFamily' => 'Inherit', #string
      'titleMaxRowsCount' => 1, #number
      'captionMaxRowsCount' => 1, #number
      'overlayTextBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'showCaption' => FALSE, #boolean
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'captionPosition' => 'bottom', #string bottom | top | center | above | below
      'captionFontSize' => 18, #number
      'captionFontColor' => '#DDDDDD', #string
      'showDescription' => FALSE, #boolean
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionPosition' => 'below', #string above | below
      'descriptionFontSize' => 18, #number
      'descriptionFontColor' => '#DDDDDD', #string
      'descriptionMaxRowsCount' => 3, #number
      'navigation' => 'none', #string none | arrows | dots | arrowsAndDots
      'arrowsSize' => 26, #number
      'arrowsColor' => 'rgba(255, 255, 255, 0.8)',
      'dotsPosition' => 'outside', #string inside | outside
      'dotsSize' => 13, #number
      'dotsGap' => 4, #number
      'activeDotColor' => '#aaaaaa', #string
      'inactiveDotsColor' => 'rgba(170, 170, 170, 0.4)', #string
      'showVideoControls' => false,
      'animationSpeed' => 800, #number
      'showVideoCover' => FALSE, #boolean
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'buttonVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'buttonPosition' => 'bottom', #string bottom | top | center | above | below
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
    ],
    'scroller' => [
      'width' => 400, #number
      'height' => 300, #number
      'equalWidth' => FALSE, #boolean
      'equalHeight' => FALSE, #boolean
      'rowCount' => 1, #number
      'scrollDirection' => 'left', #string left | right
      'backgroundColor' => '', #string
      'containerPadding' => 0, #number
      'padding' => 0, #number
      'paddingColor' => '', #string
      'borderRadius' => 0, #number
      'gap' => 20, #number
      'pauseOnHover' => TRUE, #boolean
      'hoverEffect' => 'zoom-in', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle | push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'animationSpeed' => 40, #number
      'showVideoCover' => TRUE, #boolean
      'showTitle' => FALSE, #boolean
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titleVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'titlePosition' => 'bottom', #string bottom | top | center | above | below
      'titleFontSize' => 20, #number
      'titleColor' => '#DDDDDD', #string
      'titleAlignment' => 'left', #string left | center | right
      'titleFontFamily' => 'Inherit', #string
      'titleMaxRowsCount' => 1, #number
      'captionMaxRowsCount' => 1, #number
      'overlayTextBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'showCaption' => FALSE, #boolean
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'captionPosition' => 'bottom', #string bottom | top | center | above | below
      'captionFontSize' => 18, #number
      'captionFontColor' => '#DDDDDD', #string
      'showDescription' => FALSE, #boolean
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionPosition' => 'below', #string above | below
      'descriptionFontSize' => 18, #number
      'descriptionFontColor' => '#DDDDDD', #string
      'descriptionMaxRowsCount' => 3, #number
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'buttonVisibility' => 'alwaysShown', #string alwaysShown | onHover
      'buttonPosition' => 'bottom', #string bottom | top | center | above | below
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
    ],
    'blog' => [
      'imageWidth' => 50, #number
      'imageWidthType' => '%', #string % | px | vw | rem | em
      'imageHeight' => 400, #number
      'imageHeightType' => 'px', #string px | vh | rem | em
      'imagePosition' => 'staggered', #string left | right | staggered | listed
      'spacing' => 0, #number
      'backgroundColor' => '', #string;
      'containerPadding' => 0, #number
      'imageRadius' => 0, #number
      'hoverEffect' => 'zoom-in', #string zoom-out | zoom-in | slide | rotate | blur | scale | sepia | overlay | soft-light | overlay-icon-zoom | overlay-icon-cart | overlay-icon-plus | overlay-icon-fullscreen | flash | shine | circle | push | none
      'loadedEffect' => 'slide-down', #string none | fade-in | slide-up | slide-down | slide-left | slide-right | scale-up | swing-down | drop | fly | flip
      'showTitle' => TRUE, #boolean
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titleFontSize' => 36, #number
      'titleColor' => '#000000', #string
      'titleAlignment' => 'left', #string left | center | right
      'titleMaxRowsCount' => 4, #number
      'captionMaxRowsCount' => 4, #number
      'showDescription' => TRUE, #boolean
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionFontSize' => 23, #number
      'descriptionColor' => '#333333', #string
      'descriptionMaxRowsCount' => 4, #number
      'showButton' => TRUE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 20, #number
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
      'textFontFamily' => 'Inherit', #string
      'textVerticalAlignment' => 'center', #string bottom | top | center
      'textHorizontalSpacing' => 35, #number
      'textVerticalSpacing' => 35, #number
      'paginationType' => 'simple', #string simple | scroll | loadMore | none
      'showAllItems' => TRUE, #boolean
      'showCaption' => FALSE, #boolean
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionFontSize' => 26, #number
      'captionFontColor' => '#CCCCCC', #string
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'showVideoCover' => FALSE, #boolean
    ],
    'general' => [
      'clickAction' => 'lightbox', #string none | lightbox | url
      'openUrlInNewTab' => FALSE, #boolean
      'actionUrlSource' => 'action_url', #string action_url | item_url | checkout_url
      'orderBy' => 'default', #string
      'orderDirection' => 'asc', #string
      'itemsPerPage' => 20, #number
      'activeButtonColor' => '#FFFFFF', #string
      'inactiveButtonColor' => '#D7D7D7', #string
      'loadMoreButtonColor' => '#D7D7D7', #string
      'paginationTextColor' => '#000000de', #string
      'paginationButtonTextSize' => 0.875, #float
      'paginationButtonBorderRadius' => 4, #number
      'paginationButtonBorderSize' => '', #number
      'paginationButtonBorderColor' => '', #number
      'loadMoreButtonText' => '', #string
      'paginationButtonClass' => '', #string
      'enableWatermark' => FALSE, #boolean
      'watermarkImageURL' => REACG_PLUGIN_URL . '/assets/images/icon.svg', #string
      'watermarkTransparency' => 20, #number
      'watermarkSize' => 30, #number
      'watermarkPosition' => 'middle-center', #string top-left | top-center | top-right | middle-left | middle-center | middle-right | bottom-left | bottom-center | bottom-right
      'enableSearch' => FALSE, #boolean
      'searchPlaceholderText' => '', #string
      'enableRightClickProtection' => FALSE,  #boolean
      'enableFiltering' => FALSE, #boolean
      'filterType' => 'auto', #string auto | buttons | dropdown
      'filterShowAll' => TRUE, #boolean
      'filterAllText' => '', #string
      'filterShowCount' => TRUE, #boolean
      'filterAlignment' => 'left', #string left | center | right | space-between
      'filterActiveColor' => '#FFFFFF', #string
      'filterActiveTextColor' => '#000000de', #string
      'filterInactiveColor' => '#D7D7D7', #string
      'filterInactiveTextColor' => '#000000de', #string
      'filterBorderRadius' => 4, #number
      'filterFontSize' => 14, #number
      'showFrontendSorting' => FALSE, #boolean
      'noDataText' => '', #string
    ],
    'lightbox' => [
      'isFullscreen' => TRUE, #boolean
      'width' => 800, #number
      'height' => 600, #number
      'areControlButtonsShown' => TRUE, #boolean
      'isInfinite' => TRUE, #boolean
      'padding' => 70, #number
      'showCounter' => FALSE, #boolean
      'canShare' => FALSE, #boolean
      'canDownload' => FALSE, #boolean
      'canZoom' => TRUE, #boolean
      'autoplay' => FALSE, #boolean
      'slideDuration' => 5000, #number
      'imageAnimation' => 'slideH', #string fade | blur | slideH | slideV | zoom | flip | rotate
      'openingAnimation' => 'zoom-in', #string none | fade-in | zoom-in | zoom-out | slide-up | slide-down | slide-left | slide-right | flip
      'isSlideshowAllowed' => TRUE, #boolean
      'canFullscreen' => TRUE, #boolean
      'thumbnailsPosition' => 'none', #string top | bottom | start | end | none
      'thumbnailWidth' => 120, #number
      'thumbnailHeight' => 90, #number
      'thumbnailBorder' => 0, #number
      'thumbnailBorderColor' => '', #string
      'thumbnailBorderRadius' => 0, #number
      'thumbnailPadding' => 0, #number
      'thumbnailGap' => 5, #number
      'backgroundColor' => 'rgba(0, 0, 0, 0.2)', #string;
      'textPosition' => 'bottom', #string top | bottom | above | below
      'isTextFullWidth' => TRUE, #boolean
      'textFontFamily' => 'Inherit', #string
      'textColor' => '#FFFFFF', #string
      'textBackground' => '', #string
      'invertTextColor' => FALSE, #boolean
      'showTitle' => TRUE, #bool
      'titleSource' => 'title', #string title | caption | alt | price | description | author | date_created | exif | category
      'titleFontSize' => 1.6, #float
      'titleAlignment' => 'left', #string left | center | right
      'showDescription' => TRUE, #bool
      'descriptionSource' => 'description', #string title | caption | alt | price | description | author | date_created | exif | category
      'descriptionFontSize' => 1.3, #float
      'descriptionMaxRowsCount' => 1, #number
      'showCaption' => FALSE, #boolean
      'captionSource' => 'caption', #string title | caption | alt | price | description | author | date_created | exif | category
      'captionFontSize' => 1.5, #float
      'captionFontColor' => '#FFFFFF', #string
      'showButton' => FALSE, #boolean
      'buttonText' => 'View more', #string
      'openInNewTab' => FALSE, #boolean
      'buttonAlignment' => 'left', #string left | center | right
      'buttonFontSize' => 1.3, #float
      'buttonColor' => '#afafaf80', #string
      'buttonTextColor' => '#000000de', #string
      'buttonBorderSize' => 0, #number
      'buttonBorderColor' => '#afafaf80', #string
      'buttonBorderRadius' => 4, #number
      'buttonUrlSource' => 'action_url', #string action_url | item_url | checkout_url
    ],
  ];
  protected $name = "reacg_options";

  /**
   * Validate data on allowed values.
   *
   * @param $key
   * @param $value
   *
   * @return mixed
   */
  protected function validate($key, $value) {
    $number = [
      'width',
      'height',
      'columns',
      'itemsPerPage',
      'titleFontSize',
      'thumbnailWidth',
      'thumbnailHeight',
      'thumbnailGap',
      'slideDuration',
      'rowHeight',
      'imagesCount',
      'perSlideOffset',
      'descriptionFontSize',
      'titleMaxRowsCount',
      'captionMaxRowsCount',
      'descriptionMaxRowsCount',
      'buttonFontSize',
      'imageWidth',
      'imageHeight',
      'captionFontSize',
      'arrowsSize',
      'dotsSize',
      'dotsGap',
      'rotate',
      'scrollSpeed',
      'rowCount',
    ];
    $empty_number = [
      'template_id',
      'gap',
      'itemBorder',
      'itemBorderRadius',
      'containerPadding',
      'padding',
      'borderRadius',
      'thumbnailBorder',
      'thumbnailBorderRadius',
      'thumbnailPadding',
      'spacing',
      'imageRadius',
      'textHorizontalSpacing',
      'textVerticalSpacing',
      'paginationButtonBorderRadius',
      'paginationButtonBorderSize',
      'watermarkTransparency',
      'watermarkSize',
      'buttonBorderSize',
      'buttonBorderRadius',
      'animationSpeed',
      'filterBorderRadius',
      'filterFontSize',
    ];
    $negative_number = [
      'spaceBetween',
    ];
    $boolean = [
      'showLightbox',
      'canFullscreen',
      'isTextFullWidth',
      'isFullscreen',
      'areControlButtonsShown',
      'isInfinite',
      'showCounter',
      'canShare',
      'canDownload',
      'canZoom',
      'autoplay',
      'isSlideshowAllowed',
      'shadow',
      'playAndPauseAllowed',
      'openUrlInNewTab',
      'showTitle',
      'showDescription',
      'showButton',
      'openInNewTab',
      'isFullCoverImage',
      'showCaption',
      'fillContainer',
      'invertTextColor',
      'enableWatermark',
      'enableSearch',
      'enableWhiteLabel',
      'showVideoControls',
      'enableRightClickProtection',
      'showAllItems',
      'enableScrollByImagesCount',
      'showVideoCover',
      'equalHeight',
      'equalWidth',
      'pauseOnHover',
      'enableFiltering',
      'filterShowAll',
      'filterShowCount',
      'showFrontendSorting',
    ];
    $float = [
      'scale',
      'titleFontSize',
      'descriptionFontSize',
      'captionFontSize',
      'paginationButtonTextSize',
      'buttonFontSize',
    ];
    $style = [
      'css',
      'custom_css',
    ];
    $specific = [
      'layoutMode' => [
        'allowed' => [ 'boxed', 'fullwidth', 'fullscreen' ],
        'default' => 'boxed',
      ],
      'heightMode' => [
        'allowed' => [ 'fixed', 'auto', 'aspectRatio', 'fullscreen' ],
        'default' => 'fixed',
      ],
      'type' => [
        'allowed' => [ 'thumbnails', 'mosaic', 'justified', 'masonry', 'slideshow', 'cube', 'carousel', 'coverflow', 'cards', 'blog', 'scroller' ],
        'default' => 'thumbnails',
      ],
      'direction' => [
        'allowed' => [ 'horizontal', 'vertical' ],
        'default' => 'vertical',
      ],
      'titleVisibility' => [
        'allowed' => [ 'alwaysShown', 'onHover' ],
        'default' => 'alwaysShown',
      ],
      'captionVisibility' => [
        'allowed' => [ 'alwaysShown', 'onHover' ],
        'default' => 'alwaysShown',
      ],
      'buttonVisibility' => [
        'allowed' => [ 'alwaysShown', 'onHover' ],
        'default' => 'alwaysShown',
      ],
      'titlePosition' => [
        'allowed' => [ 'bottom', 'top', 'center', 'above', 'below' ],
        'default' => 'bottom',
      ],
      'captionPosition' => [
        'allowed' => [ 'bottom', 'top', 'center', 'above', 'below' ],
        'default' => 'bottom',
      ],
      'buttonPosition' => [
        'allowed' => [ 'bottom', 'top', 'center', 'above', 'below' ],
        'default' => 'bottom',
      ],
      'descriptionPosition' => [
        'allowed' => [ 'above', 'below' ],
        'default' => 'below',
      ],
      'titleSource' => [
        'allowed' => [ 'title', 'caption', 'alt', 'price', 'description', 'author', 'date_created', 'exif', 'image_title', 'image_caption', 'image_alt', 'image_description' ],
        'default' => 'title',
      ],
      'captionSource' => [
        'allowed' => [ 'title', 'caption', 'alt', 'price', 'description', 'author', 'date_created', 'exif', 'image_title', 'image_caption', 'image_alt', 'image_description' ],
        'default' => 'caption',
      ],
      'descriptionSource' => [
        'allowed' => [ 'title', 'caption', 'alt', 'price', 'description', 'author', 'date_created', 'exif', 'image_title', 'image_caption', 'image_alt', 'image_description' ],
        'default' => 'description',
      ],
      'textVerticalAlignment' => [
        'allowed' => [ 'bottom', 'top', 'center' ],
        'default' => 'center',
      ],
      'alignment' => [
        'allowed' => [ 'top', 'center', 'bottom' ],
        'default' => 'top',
      ],
      'imageFit' => [
        'allowed' => [ 'cover', 'auto-height', 'contain' ],
        'default' => 'cover',
      ],
      'titleAlignment' => [
        'allowed' => [ 'left', 'center', 'right' ],
        'default' => 'left',
      ],
      'buttonAlignment' => [
        'allowed' => [ 'left', 'center', 'right' ],
        'default' => 'left',
      ],
      'paginationType' => [
        'allowed' => [ 'simple', 'scroll', 'loadMore', 'none' ],
        'default' => 'simple',
      ],
      'paginationButtonShape' => [
        'allowed' => [ 'rounded', 'circular' ],
        'default' => 'circular',
      ],
      'thumbnailsPosition' => [
        'allowed' => [ 'top', 'bottom', 'start', 'end', 'none' ],
        'default' => 'bottom',
      ],
      'textPosition' => [
        'allowed' => [ 'top', 'bottom', 'above', 'below' ],
        'default' => 'bottom',
      ],
      'imageAnimation' => [
        'allowed' => [ 'fade', 'blur', 'slideH', 'slideV', 'zoom', 'flip', 'rotate' ],
        'default' => 'slideH',
      ],
      'openingAnimation' => [
        'allowed' => [ 'none', 'fade-in', 'zoom-in', 'zoom-out', 'slide-up', 'slide-down', 'slide-left', 'slide-right', 'flip' ],
        'default' => 'fade-in',
      ],
      'hoverEffect' => [
        'allowed' => ['zoom-out', 'zoom-in', 'slide', 'rotate', 'blur', 'scale', 'sepia', 'overlay', 'soft-light', 'overlay-icon-zoom', 'overlay-icon-cart', 'overlay-icon-plus', 'overlay-icon-fullscreen', 'flash', 'shine', 'circle', 'push', 'image-fade', 'image-slide', 'image-overlap', 'image-flip', 'none'],
        'default' => 'none',
      ],
      'loadedEffect' => [
        'allowed' => ['none', 'fade-in', 'slide-up', 'slide-down', 'slide-left', 'slide-right', 'scale-up', 'swing-down', 'drop', 'fly', 'flip'],
        'default' => 'none',
      ],
      'orderBy' => [
        'allowed' => [ 'default', 'title', 'caption', 'description', 'date' ],
        'default' => 'default',
      ],
      'filterType' => [
        'allowed' => [ 'auto', 'buttons', 'dropdown' ],
        'default' => 'auto',
      ],
      'filterAlignment' => [
        'allowed' => [ 'left', 'center', 'right', 'space-between' ],
        'default' => 'left',
      ],
      'orderDirection' => [
        'allowed' => [ 'asc', 'desc' ],
        'default' => 'asc',
      ],
      'clickAction' => [
        'allowed' => [ 'none', 'lightbox', 'url' ],
        'default' => 'lightbox',
      ],
      'sizeTypeWidth' => [
        'allowed' => [ '%', 'px', 'vw', 'rem', 'em' ],
        'default' => '%',
      ],
      'sizeTypeHeight' => [
        'allowed' => [ 'px', 'vh', 'rem', 'em' ],
        'default' => 'px',
      ],
      'imagePosition' => [
        'allowed' => [ 'left', 'right', 'staggered', 'listed' ],
        'default' => 'staggered',
      ],
      'actionUrlSource' => [
        'allowed' => [ 'action_url', 'item_url', 'checkout_url' ],
        'default' => 'action_url',
      ],
      'buttonUrlSource' => [
        'allowed' => [ 'action_url', 'item_url', 'checkout_url' ],
        'default' => 'action_url',
      ],
      'aspectRatio' => [
        'allowed' => [ '1', '1.33', '1.5', '1.77', '0.75', '0.66', '0.56' ],
        'default' => '1.77',
      ],
      'navigation' => [
        'allowed' => [ 'none', 'arrows', 'dots', 'arrowsAndDots' ],
        'default' => 'arrows',
      ],
      'dotsPosition' => [
        'allowed' => [ 'outside', 'inside' ],
        'default' => 'outside',
      ],
      'scrollDirection' => [
        'allowed' => [ 'left', 'right' ],
        'default' => 'left',
      ],
    ];
    if ( in_array($key, $float) ) {
      return floatval($value);
    }
    elseif ( in_array($key, $empty_number) ) {
      return $value === '' || intval($value) < 0 ? '' : intval($value);
    }
    elseif ( in_array($key, $negative_number) ) {
      return intval($value);
    }
    elseif ( in_array($key, $number) ) {
      return intval(max($value, 1));
    }
    elseif ( in_array($key, $boolean) ) {
      return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
    elseif ( in_array($key, $style) ) {
      return wp_strip_all_tags($value);
    }
    elseif ( array_key_exists($key, $specific) ) {
      return in_array($value, $specific[$key]['allowed']) ? $value : $specific[$key]['default'];
    }

    return $value;
  }

  public function __construct($activate, $gallery_id = 0) {
    if ( $activate ) {
      $this->add_option();
    }
    elseif ( $gallery_id ) {
      $this->remove_option($gallery_id);
    }
  }

  /**
   * Set options default values.
   *
   * @return void
   */
  private function add_option() {
    add_option($this->name, json_encode($this->options));
  }

  /**
   * To check the method.
   *
   * @param WP_REST_Request $request
   *
   * @return void
   */
  public function options(WP_REST_Request $request) {
    if ( !is_null($request) ) {
      switch ( $request->get_method() ) {
        case "GET": {
          $this->get($request);
          break;
        }
        case "POST":
        case "PUT":
        case "PATCH": {
          $this->set($request);
          break;
        }
        case "DELETE": {
          $this->reset($request);
          break;
        }
      }
    }
  }

  /**
   * Sanitizing and validating the given data.
   *
   * @param $data
   *
   * @return mixed
   */
  protected function sanitize($data) {
    foreach ( $data as $key => $item ) {
      if ( is_array($item) ) {
        $data[$key] = $this->sanitize($item);
      }
      else {
        $item = sanitize_text_field(stripslashes($item));
        // Validate data on allowed values.
        $data[$key] = $this->validate($key, $item);
      }
    }

    return $data;
  }

  /**
   * Refill the changed data.
   *
   * @param $new_data
   * @param $saved_data
   *
   * @return mixed
   */
  protected function fill($new_data, $saved_data) {
    foreach ( $new_data as $key => $option ) {
      if ( is_array($option) && isset($saved_data[$key]) ) {
        // If the option is a group of options.
        $saved_data[$key] = $this->fill($new_data[$key], $saved_data[$key]);
      }
      else {
        // If an option has a new value change the old one with it.
        $saved_data[$key] = $option;
      }
    }

    return $saved_data;
  }

  /**
   * Set options for the given gallery.
   *
   * @param WP_REST_Request $request
   *
   * @return WP_REST_Response
   */
  private function set(WP_REST_Request $request) {
    $gallery_id = REACGLibrary::get_gallery_id($request, 'gallery_id');

    $data = $request->get_body();

    if ( empty($data) ) {
      return wp_send_json(new WP_Error( 'nothing_to_save', __( 'Nothing to save.', 'regallery' ), array( 'status' => 400 ) ), 400);
    }
    $data = json_decode($data, TRUE);

    // Modify the data structure based on the new structure.
    $data = $this->modify($data);

    // Sanitizing and validating the given data.
    $data = $this->sanitize($data);

    // Get saved options and add the changed once.
    $old_options = get_option($this->name . $gallery_id, FALSE);
    if ( !empty($old_options) ) {
      $old_data = json_decode($old_options, TRUE);
      $old_data = $this->modify($old_data);
      $data = $this->fill($data, $old_data);
    }

    $options = json_encode($data);

    $saved = update_option($this->name . $gallery_id, $options);
    $new_options = get_option($this->name . $gallery_id, $options);

    if ( $saved === TRUE || $old_options === $new_options ) {
      /* Update the options timestamp on options save to prevent data from being read from the cache.*/
      update_post_meta($gallery_id, 'options_timestamp', time());
      return $this->get($request, $gallery_id);
    }
    else {
      return wp_send_json(new WP_Error( 'nothing_saved', __( 'Nothing saved.', 'regallery' ), array( 'status' => 400 ) ), 400);
    }
  }

  /**
   * Get the default options or the options for the given gallery.
   *
   * @param $gallery_id
   *
   * @return mixed
   */
  public function get_options($gallery_id) {
    // Get options for the gallery.
    $options = get_option($this->name . $gallery_id, FALSE);

    // Get default options
    // if the gallery options do not exist
    // or fetching direct with gallery ID 0 on selecting Default template.
    if ( $options === FALSE || !$gallery_id ) {
      return $this->options;
    }

    if ( !empty($options) ) {
      $options = json_decode($options, TRUE);
    }

    // Modify the data structure based on the new structure.
    $options = $this->modify($options);

    // In case of types that previously had no lightbox functionality change their default value to none.
    $this->options['general']['clickAction'] = in_array((!isset($options['type']) ? 'thumbnails' : $options['type']), ['thumbnails', 'mosaic', 'masonry']) ? 'lightbox' : 'none';

    // If an option is missing add its default value.
    $options = $this->defaults($this->options, $options);

    // Sanitizing and validating the given data.
    $options = $this->sanitize($options);

    return $options;
  }

  /**
   * Get options rout.
   *
   * @param WP_REST_Request $request
   * @param int                  $gallery_id
   *
   * @return WP_REST_Response
   */
  private function get( WP_REST_Request $request, int $gallery_id = 0 ) {
    if ( $gallery_id === 0 ) {
      $gallery_id = REACGLibrary::get_gallery_id($request, 'gallery_id');
    }

    $options = $this->get_options($gallery_id);

    return new WP_REST_Response( wp_send_json($options, 200), 200 );
  }

  /**
   * If an option is missing add its default value.
   *
   * @param $default_options
   * @param $options
   *
   * @return mixed
   */
  protected function defaults($default_options, $options) {
    if ( !empty($options) ) {
      foreach ( $default_options as $key => $option ) {
        if ( is_array($option) ) {
          // If the option is a group of options (e.g. lightbox).
          $options[$key] = $this->defaults($default_options[$key], isset($options[$key]) ? $options[$key] : null);
        }
        elseif ( !isset($options[$key]) ) {
          // If an option is missing add its default value.
          $options[$key] = $option;
        }
      }
    }
    else {
      // If a group of options is missing add its default value.
      $options = $default_options;
    }

    return $options;
  }

  /**
   * Modify the data structure based on the new structure.
   *
   * @param $options
   *
   * @return mixed
   */
  protected function modify($options) {
    if ( !empty($options) ) {
      // Renamed options.
      $renamed = [
        'slideshow' => [
          ['old' => 'captionsPosition', 'new' => 'textPosition'],
          ['old' => 'captionFontFamily', 'new' => 'textFontFamily'],
          ['old' => 'captionColor', 'new' => 'textColor'],
        ],
        'lightbox' => [
          ['old' => 'captionsPosition', 'new' => 'textPosition'],
          ['old' => 'captionFontFamily', 'new' => 'textFontFamily'],
          ['old' => 'captionColor', 'new' => 'textColor'],
        ],
      ];
      foreach ( $renamed as $key => $group ) {
        if ( isset($options[$key]) ) {
          foreach ( $group as $value ) {
            if ( isset($options[$key][$value['old']]) ) {
              $options[$key][$value['new']] = $options[$key][$value['old']];
              unset($options[$key][$value['old']]);
            }
          }
        }
      }

      // Renamed options values.
      $renamed_values = [
        'thumbnails' => [
          'hoverEffect' =>  ['old' => 'overlay-icon', 'new' => 'overlay-icon-zoom'],
        ],
        'mosaic' => [
          'hoverEffect' =>  ['old' => 'overlay-icon', 'new' => 'overlay-icon-zoom'],
        ],
        'masonry' => [
          'hoverEffect' =>  ['old' => 'overlay-icon', 'new' => 'overlay-icon-zoom'],
        ],
        'blog' => [
          'hoverEffect' =>  ['old' => 'overlay-icon', 'new' => 'overlay-icon-zoom'],
        ],
      ];
      if ( isset($options['thumbnails']['autoHeight']) ) {
        if ( !isset($options['thumbnails']['imageFit']) ) {
          $options['thumbnails']['imageFit'] = $options['thumbnails']['autoHeight'] ? 'auto-height' : 'cover';
        }
        unset($options['thumbnails']['autoHeight']);
      }
      foreach ( $renamed_values as $key => $group ) {
        if ( isset($options[$key]) ) {
          foreach ( $group as $option => $value ) {
            if ( isset($options[$key][$option]) && $options[$key][$option] === $value['old'] ) {
              $options[$key][$option] = $value['new'];
            }
          }
        }
      }

      // Options to be moved.
      $move = [
        'lightbox' => [ 'showLightbox' ],
        'thumbnails' => [
          'width',
          'height',
          'columns',
          'gap',
          'backgroundColor',
          'padding',
          'paddingColor',
          'borderRadius',
          'hoverEffect',
          'titleVisibility',
          'titlePosition',
          'titleAlignment',
          'titleColor',
          'titleFontSize',
          'titleFontFamily',
          'paginationType',
        ],
        'general' => [
          'orderBy',
          'orderDirection',
          'itemsPerPage',
          'activeButtonColor',
          'inactiveButtonColor',
          'paginationButtonShape',
          'loadMoreButtonColor',
          'paginationTextColor',
        ],
      ];
      foreach ( $move as $to => $old_keys ) {
        // If the new group exists.
        if ( !isset($options[$to]) ) {
          $options[$to] = [];
        }
        foreach ( $old_keys as $old_key ) {
          // If the old option exists.
          if ( isset($options[$old_key]) ) {
            // Move the option to the new group.
            $options[$to][$old_key] = $options[$old_key];
            // Remove the old option.
            unset($options[$old_key]);
          }
        }
      }

      if ( isset($options['lightbox']['showLightbox']) ) {
        $options['general']['clickAction'] = in_array((!isset($options['type']) ? 'thumbnails' : $options['type']), ['thumbnails', 'mosaic', 'masonry']) && $options['lightbox']['showLightbox'] ? 'lightbox' : 'none';
        unset($options['lightbox']['showLightbox']);
      }
      if ( !empty($options['type']) && $options['type'] === "mosaic"
        && !empty($options['mosaic']) && !empty($options['mosaic']['direction']) && $options['mosaic']['direction'] === "horizontal" ) {
        $options['type'] = "justified";
        $options['justified'] = $options['mosaic'];
        unset($options['mosaic']['direction']);
        unset($options['mosaic']['rowHeight']);
        unset($options['justified']['direction']);
        unset($options['justified']['columns']);
      }
      if ( isset($options['general']['paginationButtonShape']) ) {
        unset($options['general']['paginationButtonShape']);
      }

      if ( isset($options['thumbnails']) ) {
        if ( !isset($options['thumbnails']['showTitle']) ) {
          if ( isset($options['thumbnails']['titleVisibility'])
            && $options['thumbnails']['titleVisibility'] !== "none" ) {
            $options['thumbnails']['showTitle'] = TRUE;
          }
          else {
            $options['thumbnails']['showTitle'] = FALSE;
            $options['thumbnails']['titleVisibility'] = "alwaysShown";
          }
        }
        if ( !isset($options['thumbnails']['captionVisibility']) ) {
          $options['thumbnails']['captionVisibility'] = $options['thumbnails']['titleVisibility'];
        }
        if ( !isset($options['thumbnails']['captionPosition']) ) {
          $options['thumbnails']['captionPosition'] = isset($options['thumbnails']['titlePosition']) ? $options['thumbnails']['titlePosition'] : 'bottom';
        }
      }

      if ( isset($options['mosaic']) ) {
        if ( !isset($options['mosaic']['showTitle']) ) {
          if ( isset($options['mosaic']['titleVisibility'])
            && $options['mosaic']['titleVisibility'] !== "none" ) {
            $options['mosaic']['showTitle'] = TRUE;
          }
          else {
            $options['mosaic']['showTitle'] = FALSE;
            $options['mosaic']['titleVisibility'] = "alwaysShown";
          }
        }
        if ( !isset($options['mosaic']['captionVisibility']) ) {
          $options['mosaic']['captionVisibility'] = $options['mosaic']['titleVisibility'];
        }
        if ( !isset($options['mosaic']['captionPosition']) ) {
          $options['mosaic']['captionPosition'] = isset($options['mosaic']['titlePosition']) ? $options['mosaic']['titlePosition'] : 'bottom';
        }
      }

      if ( isset($options['masonry']) ) {
        if ( !isset($options['masonry']['showTitle']) ) {
          if ( isset($options['masonry']['titleVisibility'])
            && $options['masonry']['titleVisibility'] !== "none" ) {
            $options['masonry']['showTitle'] = TRUE;
          }
          else {
            $options['masonry']['showTitle'] = FALSE;
            $options['masonry']['titleVisibility'] = "alwaysShown";
          }
        }
        if ( !isset($options['masonry']['captionVisibility']) ) {
          $options['masonry']['captionVisibility'] = $options['masonry']['titleVisibility'];
        }
        if ( !isset($options['masonry']['captionPosition']) ) {
          $options['masonry']['captionPosition'] = isset($options['masonry']['titlePosition']) ? $options['masonry']['titlePosition'] : 'bottom';
        }
      }

      if ( isset($options['justified']) ) {
        if ( !isset($options['justified']['showTitle']) ) {
          if ( isset($options['justified']['titleVisibility'])
            && $options['justified']['titleVisibility'] !== "none" ) {
            $options['justified']['showTitle'] = TRUE;
          }
          else {
            $options['justified']['showTitle'] = FALSE;
            $options['justified']['titleVisibility'] = "alwaysShown";
          }
        }
        if ( !isset($options['justified']['captionVisibility']) ) {
          $options['justified']['captionVisibility'] = $options['justified']['titleVisibility'];
        }
        if ( !isset($options['justified']['captionPosition']) ) {
          $options['justified']['captionPosition'] = isset($options['justified']['titlePosition']) ? $options['justified']['titlePosition'] : 'bottom';
        }
      }
      if ( isset($options['slideshow']) ) {
        if ( isset($options['slideshow']['textPosition'])
          && $options['slideshow']['textPosition'] === "none") {
          $options['slideshow']['showTitle'] = FALSE;
          $options['slideshow']['showCaption'] = FALSE;
          $options['slideshow']['showDescription'] = FALSE;
        }
      }
      if ( isset($options['lightbox']) ) {
        if ( isset($options['lightbox']['textPosition'])
          && $options['lightbox']['textPosition'] === "none") {
          $options['lightbox']['showTitle'] = FALSE;
          $options['lightbox']['showCaption'] = FALSE;
          $options['lightbox']['showDescription'] = FALSE;
        }
        if ( isset($options['lightbox']['isFullscreenAllowed']) ) {
          $options['lightbox']['canFullscreen'] = $options['lightbox']['isFullscreenAllowed'];
          unset($options['lightbox']['isFullscreenAllowed']);
        }
      }
    }

    return $options;
  }

  /**
   * Reset the options fot the given gallery.
   *
   * @param $request
   *
   * @return WP_REST_Response
   */
  private function reset($request) {
    $gallery_id = REACGLibrary::get_gallery_id($request, 'gallery_id');

    // Get saved options to reset only the current type options.
    $options = get_option($this->name . $gallery_id, FALSE);
    if ( !empty($options) ) {
      $data = json_decode($options, TRUE);
      if ( isset($data[$data['type']]) ) {
        // Remove the current type options.
        unset($data[$data['type']]);
      }
      if ( isset($data['general']) ) {
        // Remove general options.
        unset($data['general']);
      }
      if ( isset($data['lightbox']) ) {
        // Remove lightbox options.
        unset($data['lightbox']);
      }
      if ( isset($data['template']) ) {
        unset($data['template']);
      }
      if ( isset($data['template_id']) ) {
        unset($data['template_id']);
      }
      if ( isset($data['title']) ) {
        unset($data['title']);
      }
      if ( isset($data['css']) ) {
        unset($data['css']);
      }

      $options = json_encode($data);
      $saved = update_option($this->name . $gallery_id, $options);
      if ( $saved === TRUE ) {
        /* Update the options timestamp on options reset to prevent data from being read from the cache.*/
        update_post_meta($gallery_id, 'options_timestamp', time());
        return new WP_REST_Response( wp_send_json(__( 'Settings successfully reset.', 'regallery' ), 200), 200 );
      }
    }

    return new WP_REST_Response( wp_send_json(__( 'Settings already reset.', 'regallery' ), 200), 200 );
  }

  /**
   * Remove the options by gallery ID.
   *
   * @param $gallery_id
   *
   * @return void
   */
  private function remove_option($gallery_id) {
    delete_option($this->name . $gallery_id);
  }
}
