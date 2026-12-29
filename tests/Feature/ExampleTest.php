<?php

test('the health page is open to guests', function () {
    $this->get('/health')->assertOk()->assertDontSee(route('logout'));
});
