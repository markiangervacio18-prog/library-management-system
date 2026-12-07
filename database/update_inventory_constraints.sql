USE library_db;

ALTER TABLE books
    ADD CONSTRAINT ck_books_available_range
        CHECK (available_copies <= total_copies);

ALTER TABLE borrowed
    ADD CONSTRAINT ck_borrowed_quantity_positive
        CHECK (quantity > 0);
