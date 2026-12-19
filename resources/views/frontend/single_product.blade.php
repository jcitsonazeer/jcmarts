@php
    $metaTitle = !empty($product->meta_title) ? $product->meta_title : ($product->product_name . ' - JcMarts');
    $metaDescriptionSource = !empty($product->meta_description)
        ? $product->meta_description
        : trim(preg_replace('/\s+/', ' ', strip_tags((string) $product->description)));
    $metaDescription = $metaDescriptionSource !== ''
        ? \Illuminate\Support\Str::limit($metaDescriptionSource, 160, '')
        : ($product->product_name . ' - Buy online at JcMarts');
    $metaKeywords = !empty($product->meta_keywords)
        ? $product->meta_keywords
        : collect([
            $product->product_name,
            optional($product->brand)->brand_name,
            optional($product->subCategory)->sub_category_name,
            'JcMarts',
        ])->filter()->implode(', ');
    $canonicalUrl = route('frontend.single_product', ['product_id' => $product->id]);
@endphp
@include('frontend.header')
<div class="content-top-breadcum">

</div>

@php
    $defaultImage = asset('assets/frontend/images/no_image.png');
    $allImages = collect();

    if (!empty($product->product_image)) {
        $allImages->push(asset('storage/product/' . $product->product_image));
    }

    $galleryList = collect($galleryImages ?? []);

    if ($galleryList->isNotEmpty()) {
        $galleryList->each(function ($img) use ($allImages) {
            $allImages->push(asset('storage/product/single/' . $img));
        });
    }

    $allImages = $allImages->unique()->values();

    if ($allImages->isEmpty()) {
        $allImages = collect([$defaultImage]);
    }

    $galleryList = $allImages;
@endphp

<div id="product-product" class="container product">
    <ul class="breadcrumb">
        <li><a href="{{ route('frontend.home') }}"><i class="fa fa-home"></i></a></li>
        <li><a href="{{ route('frontend.products') }}">Products</a></li>
        @if($product->subCategory)
            <li><a href="{{ route('frontend.products', ['sub_category' => $product->subCategory->id]) }}">{{ $product->subCategory->sub_category_name }}</a></li>
        @endif
        <li><a href="javascript:void(0);">{{ $product->product_name }}</a></li>
    </ul>

    <div class="row">
        <div id="content" class="productpage col-sm-12">
            <div class="row">
                <div class="col-sm-6 col-md-5 left">
                    <div class="thumbnails">
                        <div class="product-additional-block swiper-viewport">
                            <div class="image-additional">
                                @foreach($galleryList as $imageIndex => $imagePath)
                                    <div class="item">
                                        <div class="product-thumb">
                                            <a href="javascript:void(0);" title="{{ $product->product_name }}" class="{{ $imageIndex === 0 ? 'active' : '' }}">
                                                <img src="{{ $imagePath }}"
                                                     width="126"
                                                     height="151"
                                                     title="{{ $product->product_name }}"
                                                     alt="{{ $product->product_name }}"
                                                     onerror="this.onerror=null;this.src='{{ $defaultImage }}';">
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-6 col-md-7 right">
                    @if($product->brand)
                        <div class="product-brand">{{ $product->brand->brand_name }}</div>
                    @endif
                    <div style="display:flex;align-items:center;gap:10px;">
                        <h1 style="margin:0;">{{ $product->product_name }}</h1>
                        <livewire:frontend.wishlist-toggle-button
                          :product-id="$product->id"
                          :key="'wishlist-toggle-single-' . $product->id" />
                    </div>

                    <ul class="list-unstyled detail">
                        <li class="manufacturer">
                            <div class="label">   {{ $product->product_name }} </div>
                          
                        </li>
                        <li class="stock">In Stock</li>
                    </ul>

                    <livewire:frontend.single-product-rate-selector
                        :product="$product"
                        :key="'single-product-rate-' . $product->id" />

                    <div class="addthis_inline_share_toolbox"></div>
                </div>

                <div class="col-sm-12 producttab">
                    <ul class="nav nav-tabs">
                        <li class="active"><a href="#tab-description" data-toggle="tab">Description</a></li>
                        <li><a href="#tab-specification" data-toggle="tab">Specification</a></li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane active" id="tab-description">
                            @if(!empty($product->description))
                                <p>{{ $product->description }}</p>
                            @else
                                <p>Description not available.</p>
                            @endif
                        </div>

                        <div class="tab-pane" id="tab-specification">
                            <table class="table table-bordered">
                                <thead>
                                <tr>
                                    <td colspan="2"><strong>Product Details</strong></td>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td>Sub Category</td>
                                    <td>{{ $product->subCategory ? $product->subCategory->sub_category_name : '-' }}</td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
<div class="section related wow fadeInUp" data-wow-duration="0.5s" data-wow-delay="0.5s">
<div class="section-heading">Related Products</div>

<div class="section-block">
<div class="section-product section-product product-carousel">
@forelse(($relatedProducts ?? collect()) as $relatedProduct)
    <livewire:frontend.featured-product-card
        :product="$relatedProduct"
        :key="'related-product-' . $relatedProduct->id" />
@empty
    <div class="slider-item">
        <div class="product-thumb transition">
            <div class="product-details">
                <div class="caption">
                    <h4>No related products found</h4>
                </div>
            </div>
        </div>
    </div>
@endforelse
</div>
</div>

</div>
        <div class="prodbottominfo">
    <ul class="list-unstyled">                    
                    <li data-toggle="tooltip" title="Easy Delivery">
                      <img src="{{ asset('assets/frontend/images/world.png') }}" alt=""> 
                    </li>
                    <li data-toggle="tooltip" title="100% Original Product">
                      <img src="{{ asset('assets/frontend/images/original.png') }}" alt=""> 
                    </li>
                    <li data-toggle="tooltip" title="Best Price Guaranteed">
                      <img src="{{ asset('assets/frontend/images/inquire.png') }}" alt=""> 
                    </li>
                     <li title="Online Payment" data-toggle="tooltip">
                       <img src="{{ asset('assets/frontend/images/cod.png') }}" alt=""> 
                    </li>
                </ul>
  </div>

</div>
    
</div>

@include('frontend.footer')


