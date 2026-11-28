<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\Http\Controllers\Auth\ClientRecordController;
use Illuminate\Routing\Route;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\Stage17AuthorizationFixtures as Fixtures;

/** Native policies/controller and in-memory view capture; no connector or writes. */
final class CustomerAccountPagesTest extends TestCase
{
    public function testPresentationUsesOnlyGuardIdentityWithoutQueries(): void
    {
        foreach(['wishlist','addresses','password','notifications','support'] as $page) {
            $fixture=new Fixtures;
            try {
                $actor=Fixtures::client();
                $request=$fixture->request($actor,['client_id'=>22,'account_page'=>'../admin']);
                $route=(new Route('GET','account/'.$page,[]))->defaults('account_page',$page);
                $route->bind($request);$request->setRouteResolver(static fn()=>$route);
                (new ClientRecordController)->page($request);
                self::assertSame('auth.stage16.customer.page',$fixture->viewName);
                self::assertSame($actor,$fixture->viewData['client']);
                self::assertSame($page,$fixture->viewData['page']);
                self::assertSame([],$fixture->queries);
            } finally { $fixture->close(); }
        }
    }

    public function testInactiveOrAbsentActorCannotReadPage(): void
    {
        foreach([null,Fixtures::client(['auth_status'=>'suspended'])] as $actor) {
            $fixture=new Fixtures;
            try {
                $request=$fixture->request($actor);
                $route=(new Route('GET','account/addresses',[]))->defaults('account_page','addresses');
                $route->bind($request);$request->setRouteResolver(static fn()=>$route);
                try {(new ClientRecordController)->page($request);self::fail('Unapproved identity accepted.');}
                catch(\Illuminate\Auth\Access\AuthorizationException $error){self::assertSame(403,$error->status()??403);}
                catch(HttpException $error){self::assertSame(403,$error->getStatusCode());}
                self::assertSame([],$fixture->queries);
            } finally {$fixture->close();}
        }
    }

    public function testArbitraryViewSelectionIsRejectedBeforeIdentityResolution(): void
    {
        $fixture=new Fixtures;
        try {
            $request=$fixture->request(Fixtures::client());
            $route=(new Route('GET','account/wishlist',[]))->defaults('account_page','../admin');
            $route->bind($request);$request->setRouteResolver(static fn()=>$route);
            $this->expectException(HttpException::class);
            (new ClientRecordController)->page($request);
        } finally {$fixture->close();}
    }
}
