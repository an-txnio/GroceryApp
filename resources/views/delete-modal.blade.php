{{-- Delete Confirmation Modal --}}
<div class="modal fade" id="deleteProduct{{ $product->product_id }}" tabindex="-1" aria-labelledby="deleteProductLabel{{ $product->product_id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="deleteProductLabel{{ $product->product_id }}">Move Product to Trash</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <p class="mb-3">
                    Are you sure you want to move <strong>{{ $product->product_name }}</strong> to Trash?
                </p>
                <div class="alert alert-warning small mb-0">
                    This product will be hidden from the active catalog list, and you can restore it anytime from Trash.
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form action="{{ route('products.destroy', $product->product_id) }}" method="POST" class="product-form d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Move to Trash</button>
                </form>
            </div>
        </div>
    </div>
</div>