<?php
// Mock data for portfolio demo - no database required

// Sample books data
$mock_books = json_decode(file_get_contents(__DIR__.'/books.json'),true,flags:JSON_THROW_ON_ERROR);
foreach($mock_books as &$book){
    $book['min_copies_per_user']=1;
    if($book['category']!=='Fiction') $book['category'].='s';
}
unset($book);

// Categories
$mock_categories = [
    'Big Books',
    'Board Books',
    'Fiction',
    'General References',
    'Learning Area References',
    'Storybooks',
    'Textbooks'
];


return [$mock_books,$mock_categories];