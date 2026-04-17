<?php

namespace App\Livewire;

use App\Events\MessageSend;
use App\Models\ChatMessages;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Chat extends Component
{
    public $users;
    public $selectedUser;
    public $newMessage;
    public $messages;
    public $loginId;

    public function mount(){
      $this->users=User::whereNot('id',Auth::id())->latest()->get();
      $this->selectedUser=$this->users->first();
      $this->loadMessage();
      $this->loginId=Auth::id();
    }

    public function selectUser($id){
        $this->selectedUser=User::find($id);
        $this->loadMessage();
    }
    
    public function loadMessage(){
        $this->messages=ChatMessages::query()
               ->where(function ($q) {
                   $q->where('sender_id',Auth::id())
                     ->where('receiver_id',$this->selectedUser->id);
               })
               ->orWhere(function ($q) {
                 $q->where('sender_id',$this->selectedUser->id)
                     ->where('receiver_id',Auth::id());
               })
               ->get();
    }

    public function submit(){
        if(!$this->newMessage)  return;

       $message= ChatMessages::create([
         'sender_id'=>Auth::id(),
         'receiver_id'=>$this->selectedUser->id,
         'message'=>$this->newMessage
        ]);
        
        $this->messages->push($message);
        $this->newMessage="";
        broadcast(new MessageSend($message));
    }

    public function getListeners()
    {
        return [
         "echo-private:chat.{$this->loginId},MessageSend"=>"newChatMessageNotification"
        ];
    }

    public function  newChatMessageNotification($message){
      if($message['sender_id'] == $this->selectedUser->id){
        $messageObj=ChatMessages::find($message['id']);
        $this->messages->push($messageObj);
      }
    }

    public function render()
    {
        return view('livewire.chat');
    }
}
