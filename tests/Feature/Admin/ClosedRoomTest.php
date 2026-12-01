<?php

use App\Enums\Room;
use App\Models\ClosedRoom;
use App\Enums\Weekday;
use App\Models\Course;
use App\Models\Group;
use App\Models\User;

test('un administrateur voit la liste des salles fermées', function () {
    $admin = User::factory()->admin()->create();
    ClosedRoom::factory()->create([
        'room' => Room::AmphiB->value,
        'reason' => 'Travaux',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.closed-rooms'));

    $response->assertOk();
    $response->assertSee(Room::AmphiB->value);
    $response->assertSee('Travaux');
});

test('un professeur ne peut pas voir la liste des salles fermées', function () {
    $professor = User::factory()->professor()->create();

    $response = $this->actingAs($professor)->get(route('admin.closed-rooms'));

    $response->assertForbidden();
});

test('un étudiant ne peut pas voir la liste des salles fermées', function () {
    $student = User::factory()->student()->create();

    $response = $this->actingAs($student)->get(route('admin.closed-rooms'));

    $response->assertForbidden();
});

test('un administrateur peut fermer une salle avec un motif', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post(route('admin.closed-rooms.store'), [
        'room' => Room::Salle12->value,
        'reason' => 'Inondation',
    ]);

    $response->assertRedirect(route('admin.closed-rooms'));
    $this->assertDatabaseHas('closed_rooms', [
        'room' => Room::Salle12->value,
        'reason' => 'Inondation',
    ]);
});

test('le motif de fermeture est obligatoire', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post(route('admin.closed-rooms.store'), [
        'room' => Room::Salle12->value,
        'reason' => '',
    ]);

    $response->assertSessionHasErrors('reason');
    $this->assertDatabaseCount('closed_rooms', 0);
});

test('une salle inconnue ne peut pas être fermée', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->post(route('admin.closed-rooms.store'), [
        'room' => 'Salle 99',
        'reason' => 'Travaux',
    ]);

    $response->assertSessionHasErrors('room');
    $this->assertDatabaseCount('closed_rooms', 0);
});

test('une salle ne peut pas être fermée deux fois', function () {
    $admin = User::factory()->admin()->create();
    ClosedRoom::factory()->create(['room' => Room::Salle12->value]);

    $response = $this->actingAs($admin)->post(route('admin.closed-rooms.store'), [
        'room' => Room::Salle12->value,
        'reason' => 'Panne',
    ]);

    $response->assertSessionHasErrors('room');
    $this->assertDatabaseCount('closed_rooms', 1);
});

test('un professeur ne peut pas fermer une salle', function () {
    $professor = User::factory()->professor()->create();

    $response = $this->actingAs($professor)->post(route('admin.closed-rooms.store'), [
        'room' => Room::Salle12->value,
        'reason' => 'Travaux',
    ]);

    $response->assertForbidden();
    $this->assertDatabaseCount('closed_rooms', 0);
});

test('un étudiant ne peut pas fermer une salle', function () {
    $student = User::factory()->student()->create();

    $response = $this->actingAs($student)->post(route('admin.closed-rooms.store'), [
        'room' => Room::Salle12->value,
        'reason' => 'Travaux',
    ]);

    $response->assertForbidden();
    $this->assertDatabaseCount('closed_rooms', 0);
});

test('un administrateur peut rouvrir une salle', function () {
    $admin = User::factory()->admin()->create();
    $closedRoom = ClosedRoom::factory()->create(['room' => Room::Salle12->value]);

    $response = $this->actingAs($admin)->delete(route('admin.closed-rooms.destroy', $closedRoom));

    $response->assertRedirect(route('admin.closed-rooms'));
    $this->assertDatabaseMissing('closed_rooms', ['id' => $closedRoom->id]);
});

test('un professeur ne peut pas rouvrir une salle', function () {
    $professor = User::factory()->professor()->create();
    $closedRoom = ClosedRoom::factory()->create(['room' => Room::Salle12->value]);

    $response = $this->actingAs($professor)->delete(route('admin.closed-rooms.destroy', $closedRoom));

    $response->assertForbidden();
    $this->assertDatabaseHas('closed_rooms', ['id' => $closedRoom->id]);
});

test('un étudiant ne peut pas rouvrir une salle', function () {
    $student = User::factory()->student()->create();
    $closedRoom = ClosedRoom::factory()->create(['room' => Room::Salle12->value]);

    $response = $this->actingAs($student)->delete(route('admin.closed-rooms.destroy', $closedRoom));

    $response->assertForbidden();
    $this->assertDatabaseHas('closed_rooms', ['id' => $closedRoom->id]);
});

test('un professeur ne peut pas programmer un cours dans une salle fermée', function () {
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    ClosedRoom::factory()->create(['room' => Room::AmphiB->value]);

    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => Room::AmphiB->value,
        'day_of_week' => Weekday::Monday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    $response->assertSessionHasErrors('room');
    $this->assertDatabaseCount('courses', 0);
});

test('un professeur peut programmer un cours dans une salle ouverte', function () {
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    ClosedRoom::factory()->create(['room' => Room::AmphiB->value]);

    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => Room::AmphiA->value,
        'day_of_week' => Weekday::Monday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('courses', 1);
});

test('un professeur ne peut pas déplacer un cours dans une salle fermée', function () {
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    $course = Course::factory()->for($professor, 'professor')->for($group)->create([
        'room' => Room::AmphiA->value,
        'day_of_week' => Weekday::Monday,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);
    ClosedRoom::factory()->create(['room' => Room::AmphiB->value]);

    $response = $this->actingAs($professor)->put(route('courses.update', $course), [
        'title' => $course->title,
        'room' => Room::AmphiB->value,
        'day_of_week' => Weekday::Monday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    $response->assertSessionHasErrors('room');
    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'room' => Room::AmphiA->value,
    ]);
});

test('un professeur peut de nouveau programmer un cours après la réouverture d’une salle', function () {
    $admin = User::factory()->admin()->create();
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    $closedRoom = ClosedRoom::factory()->create(['room' => Room::AmphiB->value]);

    $this->actingAs($admin)->delete(route('admin.closed-rooms.destroy', $closedRoom));

    $response = $this->actingAs($professor)->post(route('courses.store'), [
        'title' => 'Algorithmique',
        'room' => Room::AmphiB->value,
        'day_of_week' => Weekday::Monday->value,
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'group_id' => $group->id,
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertDatabaseCount('courses', 1);
});
