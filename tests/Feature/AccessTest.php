<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\TestCase;
use App\Models\User;
class AccessTest extends TestCase {
 public function test_guest_redirected():void {$this->get('/devices')->assertRedirect('/login');}
 public function test_viewer_cannot_manage_users():void {$u=new User(['name'=>'Viewer','email'=>'viewer@example.test','role'=>'viewer','active'=>true]);$this->actingAs($u)->get('/users')->assertForbidden();}
 public function test_viewer_cannot_create_device():void {$u=new User(['name'=>'Viewer','email'=>'viewer@example.test','role'=>'viewer','active'=>true]);$this->actingAs($u)->post('/devices/save',[])->assertForbidden();}
 public function test_jalali_conversion():void {$this->assertSame('2025-03-21',\App\Services\Dates::parse('1404/01/01'));$this->assertNull(\App\Services\Dates::parse('1404/13/01'));}
}
