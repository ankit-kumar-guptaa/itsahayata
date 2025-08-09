<?php Core\View::section('content'); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0">Library Books</h4>
        <p class="text-muted mb-0">Manage library collection</p>
    </div>
    <div>
        <a href="/library/add-book" class="btn btn-primary me-2">
            <i class="fas fa-plus me-2"></i>Add Book
        </a>
        <a href="/library/issue" class="btn btn-outline-primary">
            <i class="fas fa-hand-paper me-2"></i>Issue Book
        </a>
    </div>
</div>

<!-- Search & Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search Books</label>
                <input type="text" class="form-control" name="search" 
                       value="<?php echo $search ?? ''; ?>" placeholder="Title, Author, ISBN...">
            </div>
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['category']; ?>" 
                            <?php echo ($selected_category == $category['category']) ? 'selected' : ''; ?>>
                        <?php echo $category['category']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Search</button>
            </div>
            <div class="col-md-2">
                <a href="/library/books" class="btn btn-outline-secondary w-100">Clear</a>
            </div>
        </form>
    </div>
</div>

<!-- Books Table -->
<div class="card">
    <div class="card-body">
        <?php if (!empty($books)): ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>ISBN</th>
                        <th>Total Copies</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                    <tr>
                        <td>
                            <div>
                                <strong><?php echo $book['title']; ?></strong>
                                <br><small class="text-muted">Published: <?php echo $book['publication_year']; ?></small>
                            </div>
                        </td>
                        <td><?php echo $book['author']; ?></td>
                        <td><span class="badge bg-info"><?php echo $book['category']; ?></span></td>
                        <td><?php echo $book['isbn'] ?: 'N/A'; ?></td>
                        <td><?php echo $book['total_copies']; ?></td>
                        <td>
                            <span class="badge <?php echo $book['available_copies'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo $book['available_copies']; ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($book['available_copies'] > 0): ?>
                                <span class="badge bg-success">Available</span>
                            <?php else: ?>
                                <span class="badge bg-warning">Out of Stock</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="/library/edit-book/<?php echo $book['id']; ?>" class="btn btn-outline-success" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($book['available_copies'] > 0): ?>
                                <a href="/library/issue?book_id=<?php echo $book['id']; ?>" class="btn btn-outline-primary" title="Issue">
                                    <i class="fas fa-hand-paper"></i>
                                </a>
                                <?php endif; ?>
                                <button class="btn btn-outline-danger" onclick="confirmDelete(<?php echo $book['id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-book fa-4x text-muted mb-3"></i>
            <h5 class="text-muted">No Books Found</h5>
            <p class="text-muted">Start building your library collection</p>
            <a href="/library/add-book" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Add First Book
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php Core\View::endSection(); ?>

<?php Core\View::section('scripts'); ?>
<script>
function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this book? This action cannot be undone.')) {
        window.location.href = `/library/books/delete/${id}`;
    }
}
</script>
<?php Core\View::endSection(); ?>

<?php Core\View::render('layouts.app', ['title' => 'Library Books']); ?>
