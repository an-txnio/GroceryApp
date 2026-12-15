{{-- DELETE CONFIRMATION MODAL --}}
<div
    class="modal fade"
    id="deleteProduct{{ $product->product_id }}"
    tabindex="-1"
    aria-labelledby="deleteProductLabel{{ $product->product_id }}"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5
                    class="modal-title"
                    id="deleteProductLabel{{ $product->product_id }}">
                    Move Product to Trash
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Close">
                </button>

            </div>


            <div class="modal-body">

                <p>
                    Are you sure you want to move
                    <strong>{{ $product->product_name }}</strong>
                    to Trash?
                </p>

                <div class="alert alert-warning mb-0">

                    This product will be removed from the
                    active product list.

                    <br><br>

                    You can restore it later from Trash.

                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal">
                    Cancel
                </button>

                <form
                    action="{{ route('products.destroy', $product->product_id) }}"
                    method="POST"
                    class="product-form">

                    @csrf
                    @method('DELETE')

                    <button
                        type="submit"
                        class="btn btn-danger">
                        Move to Trash
                    </button>

                </form>

            </div>

        </div>

    </div>

</div>