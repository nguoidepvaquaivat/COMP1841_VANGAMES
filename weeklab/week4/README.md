# COMP1841 - Week 4 Lab

Open `http://localhost/WEB1/week4/` after starting Apache and MySQL in XAMPP.

- `con/`: PHP PDO connection; prints the success message required in task 1.
- `jokes/`: selects and prints joke text from MySQL for task 2.
- `jokes_pic/`: optional date formatting, images, and HTML table.
- `data/joke.sql`: the unmodified SQL file extracted from the supplied Week 4 ZIP.

This Week 4 site now connects to `COMP1841_WEEK5` after the requested database rename. The live database has a `joke` table linked to `author` through `joke.authorid` for the later Week 6 exercise. `data/joke.sql` remains the original supplied Week 4 source file; it does not include the later author relationship.

`SQLexercises1_solutions.pdf` repeats the ten employee queries already covered in Week 3; the Week 4 lab itself asks for the PDO and joke pages above.
