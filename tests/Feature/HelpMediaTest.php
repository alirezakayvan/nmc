<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
class HelpMediaTest extends TestCase {
 private function user(string $role): User {return new User(['name'=>'Test','email'=>'test@example.test','role'=>$role,'active'=>true]);}
 public function test_viewer_cannot_replace_help_image():void {$this->actingAs($this->user('viewer'))->post('/help/image/bases',[])->assertForbidden();}
 public function test_admin_cannot_upload_unknown_slot():void {$this->actingAs($this->user('admin'))->post('/help/image/unknown',[])->assertNotFound();}
 public function test_admin_cannot_upload_svg():void {$this->actingAs($this->user('admin'))->postJson('/help/image/bases',['image'=>UploadedFile::fake()->createWithContent('test.svg','<svg xmlns="http://www.w3.org/2000/svg"/>')])->assertUnprocessable();}
 public function test_guest_cannot_read_private_image():void {$this->get('/help/image/bases')->assertRedirect('/login');}
}
