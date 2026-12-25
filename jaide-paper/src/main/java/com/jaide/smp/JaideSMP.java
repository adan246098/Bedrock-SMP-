package com.jaide.smp;

import org.bukkit.*;
import org.bukkit.command.*;
import org.bukkit.entity.Player;
import org.bukkit.event.*;
import org.bukkit.event.inventory.InventoryClickEvent;
import org.bukkit.inventory.*;
import org.bukkit.inventory.meta.ItemMeta;
import org.bukkit.plugin.java.JavaPlugin;
import java.util.*;

public final class JaideSMP extends JavaPlugin implements Listener {
  private final Map<UUID,Double> balances=new HashMap<>();
  private final Map<UUID,String> ranks=new HashMap<>();
  private final Map<UUID,Location> homes=new HashMap<>();
  private final Map<UUID,Long> sessions=new HashMap<>();
  private final Map<UUID,Long> playtime=new HashMap<>();
  private final Map<UUID,UUID> tpa=new HashMap<>();
  private final Map<Integer,Auction> auctions=new LinkedHashMap<>();
  private Location spawn; private int nextAuction=1;
  private static final List<String> RANKS=List.of("MEMBER","VIP","MVP","ELITE","LEGEND","STAFF","ADMIN");
  private record Auction(UUID seller, ItemStack item, double price) {}

  @Override public void onEnable(){
    saveDefaultConfig(); loadData(); getServer().getPluginManager().registerEvents(this,this);
    for(String c: List.of("spawn","setspawn","home","sethome","tpa","tpaccept","balance","bal","pay","rank","setrank","ranks","shop","ah","ahsell","ahbuy","playtime","jaide")) {
      if(getCommand(c)!=null)getCommand(c).setExecutor(this);
    }
    getServer().getScheduler().runTaskTimer(this,()->saveData(),1200L,1200L);
    getLogger().info("JAIDE SMP enabled.");
  }
  @Override public void onDisable(){ saveData(); }
  private void loadData(){
    if(getConfig().contains("spawn"))spawn=(Location)getConfig().get("spawn");
    for(String k:getConfig().getConfigurationSection("balances")==null?Collections.<String>emptySet():getConfig().getConfigurationSection("balances").getKeys(false)) balances.put(UUID.fromString(k),getConfig().getDouble("balances."+k));
    for(String k:getConfig().getConfigurationSection("ranks")==null?Collections.<String>emptySet():getConfig().getConfigurationSection("ranks").getKeys(false)) ranks.put(UUID.fromString(k),getConfig().getString("ranks."+k));
    for(String k:getConfig().getConfigurationSection("homes")==null?Collections.<String>emptySet():getConfig().getConfigurationSection("homes").getKeys(false)) homes.put(UUID.fromString(k),(Location)getConfig().get("homes."+k));
    for(String k:getConfig().getConfigurationSection("playtime")==null?Collections.<String>emptySet():getConfig().getConfigurationSection("playtime").getKeys(false)) playtime.put(UUID.fromString(k),getConfig().getLong("playtime."+k));
    if(getConfig().isConfigurationSection("auctions")) for(String k:getConfig().getConfigurationSection("auctions").getKeys(false)){
      var s=getConfig().getConfigurationSection("auctions."+k); auctions.put(Integer.parseInt(k),new Auction(UUID.fromString(s.getString("seller")),(ItemStack)s.get("item"),s.getDouble("price")));
    }
    nextAuction= getConfig().getInt("next-auction",1);
  }
  private void saveData(){
    getConfig().set("spawn",spawn);
    balances.forEach((k,v)->getConfig().set("balances."+k,v));
    ranks.forEach((k,v)->getConfig().set("ranks."+k,v));
    homes.forEach((k,v)->getConfig().set("homes."+k,v));
    playtime.forEach((k,v)->getConfig().set("playtime."+k,v));
    getConfig().set("auctions",null);
    auctions.forEach((id,a)->{String p="auctions."+id;getConfig().set(p+".seller",a.seller.toString());getConfig().set(p+".item",a.item);getConfig().set(p+".price",a.price);});
    getConfig().set("next-auction",nextAuction); saveConfig();
  }
  private double bal(Player p){return balances.getOrDefault(p.getUniqueId(),100.0);}
  private void setBal(Player p,double v){balances.put(p.getUniqueId(),v);}
  private String rank(Player p){return ranks.getOrDefault(p.getUniqueId(),"MEMBER");}
  private boolean admin(CommandSender s){if(s.hasPermission("jaide.admin"))return true;s.sendMessage("§cYou need jaide.admin.");return false;}
  private Player target(String n){return Bukkit.getPlayerExact(n);}
  private void msg(CommandSender s,String m){s.sendMessage("§8[§bJAIDE§8] §f"+m);}
  @Override public boolean onCommand(CommandSender s,Command cmd,String label,String[] a){
    String c=cmd.getName().toLowerCase(Locale.ROOT);
    if(c.equals("ranks")){msg(s,"Ranks: §eMEMBER, VIP, MVP, ELITE, LEGEND, STAFF, ADMIN");return true;}
    if(c.equals("jaide")){msg(s,"JAIDE SMP commands: /spawn /setspawn /sethome /home /tpa /balance /pay /rank /shop /ah");return true;}
    if(c.equals("setspawn")){if(!admin(s)||!(s instanceof Player p))return true;spawn=p.getLocation();saveData();msg(s,"Spawn saved.");return true;}
    if(c.equals("spawn")){if(!(s instanceof Player p))return true;if(spawn==null){msg(s,"Spawn has not been set.");return true;}p.teleport(spawn);msg(s,"Teleported to spawn.");return true;}
    if(c.equals("sethome")){if(!(s instanceof Player p))return true;homes.put(p.getUniqueId(),p.getLocation());saveData();msg(s,"Home set.");return true;}
    if(c.equals("home")){if(!(s instanceof Player p))return true;Location h=homes.get(p.getUniqueId());if(h==null)msg(s,"Set your home first with /sethome.");else{p.teleport(h);msg(s,"Welcome home.");}return true;}
    if(c.equals("balance")||c.equals("bal")){if(s instanceof Player p)msg(s,"Balance: §a$"+String.format(Locale.US,"%.2f",bal(p)));return true;}
    if(c.equals("pay")){if(!(s instanceof Player p)||a.length<2)return usage(s,"/pay <player> <amount>");Player t=target(a[0]);double n=number(a[1]);if(t==null||n<=0||bal(p)<n){msg(s,"Player, amount, or balance is invalid.");return true;}setBal(p,bal(p)-n);setBal(t,bal(t)+n);msg(p,"You paid "+t.getName()+" $"+n);msg(t,"You received $"+n+" from "+p.getName());return true;}
    if(c.equals("rank")){if(s instanceof Player p)msg(s,"Your rank: §e"+rank(p));return true;}
    if(c.equals("setrank")){if(!admin(s)||a.length<2)return usage(s,"/setrank <player> <rank>");Player t=target(a[0]);String r=a[1].toUpperCase(Locale.ROOT);if(t==null||!RANKS.contains(r)){msg(s,"Online player and valid rank required.");return true;}ranks.put(t.getUniqueId(),r);msg(s,"Set "+t.getName()+" rank to "+r);msg(t,"Your rank is now "+r);return true;}
    if(c.equals("tpa")){if(!(s instanceof Player p)||a.length<1)return usage(s,"/tpa <player>");Player t=target(a[0]);if(t==null||t.equals(p)){msg(s,"Player not found.");return true;}tpa.put(t.getUniqueId(),p.getUniqueId());msg(t,p.getName()+" requests to teleport. Use /tpaccept within 60 seconds.");msg(p,"Request sent.");Bukkit.getScheduler().runTaskLater(this,()->tpa.remove(t.getUniqueId(),p.getUniqueId()),1200L);return true;}
    if(c.equals("tpaccept")){if(!(s instanceof Player p))return true;UUID id=tpa.remove(p.getUniqueId());Player from=id==null?null:Bukkit.getPlayer(id);if(from==null)msg(p,"No pending request.");else{from.teleport(p);msg(p,"Request accepted.");msg(from,"Teleporting.");}return true;}
    if(c.equals("playtime")){if(!(s instanceof Player p))return true;long sec=(playtime.getOrDefault(p.getUniqueId(),0L)+(System.currentTimeMillis()-sessions.getOrDefault(p.getUniqueId(),System.currentTimeMillis()))/1000);msg(p,"Playtime: "+(sec/3600)+"h "+((sec%3600)/60)+"m");return true;}
    if(c.equals("shop")){if(!(s instanceof Player p))return true;openShop(p);return true;}
    if(c.equals("ah")){if(a.length==0){msg(s,"Auction listings:");auctions.forEach((id,x)->msg(s,"#"+id+" "+x.item.getType()+" x"+x.item.getAmount()+" - $"+x.price+" (/ahbuy "+id+")"));if(auctions.isEmpty())msg(s,"No listings.");return true;}return true;}
    if(c.equals("ahsell")){if(!(s instanceof Player p)||a.length<1)return usage(s,"/ahsell <price>");double price=number(a[0]);ItemStack item=p.getInventory().getItemInMainHand();if(price<=0||item.getType().isAir()){msg(p,"Hold an item and enter a valid price.");return true;}auctions.put(nextAuction,new Auction(p.getUniqueId(),item.clone(),price));msg(p,"Listed as #"+nextAuction+" for $"+price+". Use /ah to view.");nextAuction++;p.getInventory().setItemInMainHand(null);return true;}
    if(c.equals("ahbuy")){if(!(s instanceof Player p)||a.length<1)return usage(s,"/ahbuy <id>");try{int id=Integer.parseInt(a[0]);Auction x=auctions.get(id);if(x==null||x.seller.equals(p.getUniqueId())||bal(p)<x.price){msg(p,"Listing unavailable, your own listing, or insufficient balance.");return true;}Player seller=Bukkit.getPlayer(x.seller);if(seller==null){msg(p,"Seller must be online for this simple auction version.");return true;}if(p.getInventory().firstEmpty()<0){msg(p,"Your inventory is full.");return true;}setBal(p,bal(p)-x.price);setBal(seller,bal(seller)+x.price);p.getInventory().addItem(x.item);auctions.remove(id);msg(p,"Purchased listing #"+id);msg(seller,"Your item sold for $"+x.price);}catch(NumberFormatException ex){msg(p,"Invalid listing ID.");}return true;}
    return false;
  }
  private boolean usage(CommandSender s,String t){msg(s,"Usage: "+t);return true;}
  private double number(String s){try{return Double.parseDouble(s);}catch(Exception e){return -1;}}
  private void openShop(Player p){
    Inventory inv=Bukkit.createInventory(null,27,"§2JAIDE Shop");
    add(inv,10,Material.DIAMOND, "Diamond",100);add(inv,12,Material.IRON_INGOT,"Iron Ingot",15);add(inv,14,Material.GOLD_INGOT,"Gold Ingot",25);add(inv,16,Material.EMERALD,"Emerald",75);p.openInventory(inv);
  }
  private void add(Inventory inv,int slot,Material m,String name,double price){ItemStack it=new ItemStack(m,1);ItemMeta meta=it.getItemMeta();meta.setDisplayName("§b"+name);meta.setLore(List.of("§7Price: §a$"+price,"§eClick to purchase"));it.setItemMeta(meta);inv.setItem(slot,it);}
  @EventHandler public void click(InventoryClickEvent e){if(!(e.getWhoClicked() instanceof Player p)||e.getView().getTitle().equals("§2JAIDE Shop")==false)return;e.setCancelled(true);ItemStack it=e.getCurrentItem();if(it==null||it.getType().isAir())return;double price=switch(it.getType()){case DIAMOND->100;case IRON_INGOT->15;case GOLD_INGOT->25;case EMERALD->75;default->-1;};if(price<0)return;if(bal(p)<price||p.getInventory().firstEmpty()<0){msg(p,"Not enough money or inventory full.");return;}setBal(p,bal(p)-price);p.getInventory().addItem(new ItemStack(it.getType()));msg(p,"Purchased "+it.getType()+" for $"+price);}
  @EventHandler public void join(org.bukkit.event.player.PlayerJoinEvent e){sessions.put(e.getPlayer().getUniqueId(),System.currentTimeMillis());}
  @EventHandler public void quit(org.bukkit.event.player.PlayerQuitEvent e){UUID id=e.getPlayer().getUniqueId();playtime.put(id,playtime.getOrDefault(id,0L)+(System.currentTimeMillis()-sessions.getOrDefault(id,System.currentTimeMillis()))/1000);sessions.remove(id);saveData();}
}